<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use Illuminate\Support\Facades\DB;
use App\Services\StockManager;
use Exception;

class CheckoutProcessor
{
    protected StockManager $stockManager;

    public function __construct(StockManager $stockManager)
    {
        $this->stockManager = $stockManager;
    }

    /**
     * Process checkout transactionally.
     */
    public function process(
        array $cartItems,
        string $paymentMethod,
        float $discount = 0.00,
        float $cashTendered = 0.00,
        float $splitCash = 0.00,
        float $splitDigital = 0.00,
        ?int $customerId = null,
        float $loyaltyPointsEarned = 0.00,
        float $loyaltyPointsRedeemed = 0.00,
        float $loyaltyPointsRedeemedAmount = 0.00,
        int $userId = 1
    ): Sale {
        return DB::transaction(function () use (
            $cartItems,
            $paymentMethod,
            $discount,
            $cashTendered,
            $splitCash,
            $splitDigital,
            $customerId,
            $loyaltyPointsEarned,
            $loyaltyPointsRedeemed,
            $loyaltyPointsRedeemedAmount,
            $userId
        ) {
            // 1. Verify active shift
            $shift = Shift::where('user_id', $userId)->where('status', 'open')->lockForUpdate()->first();
            if (!$shift) {
                throw new Exception('No active shift. Please open a shift first.');
            }

            if (!$cartItems || !in_array($paymentMethod, ['cash', 'card', 'upi', 'split', 'on_account'], true)
                || min($discount, $splitCash, $splitDigital, $cashTendered, $loyaltyPointsRedeemed) < 0) {
                throw new Exception('Invalid payment details.');
            }
            $customer = $customerId ? Customer::lockForUpdate()->findOrFail($customerId) : null;
            if ($paymentMethod === 'on_account' && !$customer) {
                throw new Exception('Select a customer for credit sales.');
            }

            foreach ($cartItems as $index => $item) {
                $product = Product::where('id', $item['id'])->lockForUpdate()->first();
                if (!$product || !$product->is_active) {
                    throw new Exception("Product {$item['name']} not found.");
                }

                $unitId = $item['unitId'] ?? null;
                if (!$unitId) {
                    $unitId = $product->base_unit_id;
                }

                $price = round($product->selling_price * $this->stockManager->convertToBase($product, 1, $unitId), 2);
                $lineDiscount = $item['itemDiscount'] ?? 0;
                if (!is_numeric($item['qty'] ?? null) || $item['qty'] <= 0 || !is_finite((float)$item['qty'])
                    || !is_numeric($lineDiscount) || $lineDiscount < 0 || $lineDiscount > $price || $price <= 0) {
                    throw new Exception('Invalid quantity, price or discount.');
                }
                $cartItems[$index]['price'] = $price;
                $cartItems[$index]['taxRate'] = $product->taxRate?->rate ?? 0;

                // Check stock levels before deducting
                $baseQtyToDeduct = $this->stockManager->convertToBase($product, (float)$item['qty'], $unitId);
                if ($product->stock_balance < $baseQtyToDeduct) {
                    throw new Exception("Insufficient stock for product {$product->name}. Available stock: " . $this->stockManager->getFormattedStock($product->id, $unitId) . " " . ($item['unitShortName'] ?? ''));
                }
            }

            // 3. Calculate tax and subtotal
            $subtotal = 0;
            $totalTax = 0;
            foreach ($cartItems as $item) {
                $itemBase  = ($item['price'] - ($item['itemDiscount'] ?? 0)) * $item['qty'];
                $itemTax   = round($itemBase * ($item['taxRate'] ?? 0) / 100, 2);
                $subtotal += $itemBase;
                $totalTax += $itemTax;
            }

            $settings = $customer ? \App\Models\BusinessSetting::first() : null;
            $loyalty = $settings?->enable_loyalty;
            if ($loyaltyPointsRedeemed > 0 && (!$loyalty || $customer->loyalty_points < $loyaltyPointsRedeemed
                || $customer->loyalty_points < $settings->loyalty_min_redemption_points)) {
                throw new Exception('Invalid loyalty redemption.');
            }
            $loyaltyPointsRedeemedAmount = round($loyaltyPointsRedeemed * ($settings?->loyalty_redeem_rate ?? 0), 2);
            $total = round($subtotal + $totalTax - $discount - $loyaltyPointsRedeemedAmount, 2);
            $loyaltyPointsEarned = $loyalty ? round($total * $settings->loyalty_earn_rate / 100, 2) : 0;
            if ($total < 0 || ($paymentMethod === 'cash' && $cashTendered < $total)
                || ($paymentMethod === 'split' && round($splitCash + $splitDigital, 2) !== $total)) {
                throw new Exception('Payment does not cover the sale.');
            }
            $change = $paymentMethod === 'cash' ? max(0.00, $cashTendered - $total) : 0.00;

            // 4. Create sale record
            $sale = Sale::create([
                'shift_id'        => $shift->id,
                'user_id'         => $userId,
                'customer_id'     => $customerId ?: null,
                'total_amount'    => $total,
                'tax_amount'      => $totalTax,
                'discount_amount' => $discount,
                'payment_method'  => $paymentMethod,
                'cash_tendered'   => $paymentMethod === 'cash' ? $cashTendered : null,
                'change_given'    => $change,
                'split_cash'      => $paymentMethod === 'split' ? $splitCash : null,
                'split_digital'   => $paymentMethod === 'split' ? $splitDigital : null,
                'loyalty_points_earned'          => $loyaltyPointsEarned,
                'loyalty_points_redeemed'        => $loyaltyPointsRedeemed,
                'loyalty_points_redeemed_amount' => $loyaltyPointsRedeemedAmount,
                'paid_at'         => now(),
            ]);

            // 5. Create sale items & deduct stock batches in FEFO order
            foreach ($cartItems as $item) {
                $unitId = $item['unitId'] ?? null;
                if (!$unitId) {
                    $p = Product::findOrFail($item['id']);
                    $unitId = $p->base_unit_id;
                }

                $itemDiscount = ($item['itemDiscount'] ?? 0) * $item['qty'];
                $itemBase     = ($item['price'] - ($item['itemDiscount'] ?? 0)) * $item['qty'];
                $itemTaxAmt   = round($itemBase * ($item['taxRate'] ?? 0) / 100, 2);

                SaleItem::create([
                    'sale_id'         => $sale->id,
                    'product_id'      => $item['id'],
                    'quantity'        => $item['qty'],
                    'unit_price'      => $item['price'],
                    'discount_amount' => $itemDiscount,
                    'tax_amount'      => $itemTaxAmt,
                    'tax_rate'        => $item['taxRate'] ?? 0,
                    'total_price'     => $itemBase + $itemTaxAmt,
                    'unit_id'         => $unitId,
                ]);

                // Deduct stock using the batch-aware manager
                $this->stockManager->deductStock(
                    productId: $item['id'],
                    quantity: (float)$item['qty'],
                    unitId: $unitId,
                    note: "Sale {$sale->receipt_number}",
                    sourceType: 'sale',
                    sourceId: $sale->id
                );
            }

            // 6. Update shift totals
            $cashPart    = $paymentMethod === 'cash' ? $total : ($paymentMethod === 'split' ? $splitCash : 0);
            $digitalPart = in_array($paymentMethod, ['card', 'upi']) ? $total : ($paymentMethod === 'split' ? $splitDigital : 0);
            $shift->increment('cash_sales', $cashPart);
            $shift->increment('digital_sales', $digitalPart);

            // 7. Add credit if "on-account" payment
            if ($paymentMethod === 'on_account' && $customerId) {
                Customer::find($customerId)?->addCredit($total);
            }

            // 8. Adjust customer loyalty points
            if ($customerId) {
                $customer = Customer::find($customerId);
                if ($customer) {
                    if ($loyaltyPointsRedeemed > 0) {
                        $customer->decrement('loyalty_points', $loyaltyPointsRedeemed);
                    }
                    if ($loyaltyPointsEarned > 0) {
                        $customer->increment('loyalty_points', $loyaltyPointsEarned);
                    }
                }
            }

            return $sale;
        });
    }
}
