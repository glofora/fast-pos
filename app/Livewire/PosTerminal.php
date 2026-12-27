<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\TaxRate;
use App\Models\UnitConversion;
use Livewire\Component;

class PosTerminal extends Component
{
    public string $paymentMethod   = 'cash';
    public float  $discountAmount  = 0;
    public float  $cashTendered    = 0;
    public float  $splitCash       = 0;
    public float  $splitDigital    = 0;
    public ?int   $customerId      = null;
    public string $customerSearch  = '';

    /**
     * Process checkout — cart is built client-side in Alpine.js, submitted once.
     *
     * @param  array  $cartItems   [{id, name, price, qty, itemDiscount, taxRate, taxName, total}]
     */
    public function checkout(array $cartItems, string $paymentMethod, float $discount, float $cashTendered, float $splitCash, float $splitDigital, ?int $customerId, float $loyaltyPointsEarned = 0, float $loyaltyPointsRedeemed = 0, float $loyaltyPointsRedeemedAmount = 0): void
    {
        $this->skipRender();
        if (empty($cartItems)) {
            $this->dispatch('pos-error', message: 'Cart is empty.');
            return;
        }

        try {
            $processor = app(\App\Services\CheckoutProcessor::class);
            $sale = $processor->process(
                cartItems: $cartItems,
                paymentMethod: $paymentMethod,
                discount: $discount,
                cashTendered: $cashTendered,
                splitCash: $splitCash,
                splitDigital: $splitDigital,
                customerId: $customerId,
                loyaltyPointsEarned: $loyaltyPointsEarned,
                loyaltyPointsRedeemed: $loyaltyPointsRedeemed,
                loyaltyPointsRedeemedAmount: $loyaltyPointsRedeemedAmount,
                userId: auth()->id()
            );

            $change = $paymentMethod === 'cash' ? max(0.00, $cashTendered - $sale->total_amount) : 0.00;
            $updatedCustomer = $customerId ? Customer::find($customerId) : null;

            $this->dispatch(
                'checkout-complete',
                saleId: $sale->id,
                receiptNumber: $sale->receipt_number,
                receiptUrl: \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'receipts.public.show', now()->addDays(7), ['receipt_number' => $sale->receipt_number]
                ),
                total: $sale->total_amount,
                change: $change,
                paymentMethod: $paymentMethod,
                loyaltyPointsEarned: (float)$sale->loyalty_points_earned,
                loyaltyPointsRedeemed: $loyaltyPointsRedeemed,
                loyaltyPointsRedeemedAmount: (float)$sale->loyalty_points_redeemed_amount,
                updatedCustomerPoints: $updatedCustomer ? (float)$updatedCustomer->loyalty_points : 0
            );
        } catch (\Exception $e) {
            $this->dispatch('pos-error', message: $e->getMessage());
        }
    }

    public function findCustomer(string $query): array
    {
        $this->skipRender();
        if (strlen($query) < 2) return [];
        return Customer::where('name', 'like', "%{$query}%")
            ->orWhere('phone', 'like', "%{$query}%")
            ->limit(5)->get(['id', 'name', 'phone', 'credit_balance', 'loyalty_points'])->toArray();
    }

    public function quickCreateCustomer(string $name, ?string $phone): array
    {
        $this->skipRender();
        if (empty(trim($name))) {
            throw new \Exception("Customer name is required.");
        }

        if ($phone && Customer::where('phone', $phone)->exists()) {
            throw new \Exception("A customer with this phone number already exists.");
        }

        $customer = Customer::create([
            'name' => trim($name),
            'phone' => $phone ? trim($phone) : null,
            'credit_balance' => 0.00,
            'loyalty_points' => 0,
        ]);

        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'credit_balance' => (float)$customer->credit_balance,
            'loyalty_points' => (float)$customer->loyalty_points,
        ];
    }

    public function render()
    {
        $globalConversions = UnitConversion::whereNull('product_id')->with(['fromUnit', 'toUnit'])->get();

        $products = Product::active()
            ->with(['category', 'brand', 'taxRate', 'baseUnit', 'unitConversions.fromUnit'])
            ->get()
            ->map(function($p) use ($globalConversions) {
                // Get product-specific conversions
                $conversions = $p->unitConversions->map(fn($uc) => [
                    'unit_id'    => $uc->from_unit_id,
                    'short_name' => $uc->fromUnit->short_name ?? '',
                    'name'       => $uc->fromUnit->name ?? '',
                    'operator'   => $uc->operator,
                    'factor'     => (float) $uc->factor,
                ])->toArray();

                // Find global conversions matching this product's base unit
                $matchingGlobals = $globalConversions->filter(function($gc) use ($p) {
                    return $gc->to_unit_id === $p->base_unit_id || $gc->from_unit_id === $p->base_unit_id;
                });

                foreach ($matchingGlobals as $gc) {
                    $targetUnitId = $gc->to_unit_id === $p->base_unit_id ? $gc->from_unit_id : $gc->to_unit_id;
                    $alreadyExists = collect($conversions)->contains('unit_id', $targetUnitId);

                    if (!$alreadyExists) {
                        if ($gc->to_unit_id === $p->base_unit_id) {
                            $conversions[] = [
                                'unit_id'    => $gc->from_unit_id,
                                'short_name' => $gc->fromUnit->short_name ?? '',
                                'name'       => $gc->fromUnit->name ?? '',
                                'operator'   => $gc->operator,
                                'factor'     => (float) $gc->factor,
                            ];
                        } else {
                            $op = $gc->operator === 'multiply' ? 'divide' : 'multiply';
                            $conversions[] = [
                                'unit_id'    => $gc->to_unit_id,
                                'short_name' => $gc->toUnit->short_name ?? '',
                                'name'       => $gc->toUnit->name ?? '',
                                'operator'   => $op,
                                'factor'     => (float) $gc->factor,
                            ];
                        }
                    }
                }

                return [
                    'id'            => $p->id,
                    'name'          => $p->name,
                    'sku'           => $p->sku,
                    'barcode'       => $p->barcode,
                    'price'         => (float) $p->selling_price,
                    'stock'         => (float) $p->stock_balance,
                    'base_unit_id'  => $p->base_unit_id ?: 0,
                    'base_unit'     => [
                        'id'         => $p->baseUnit->id ?? 0,
                        'name'       => $p->baseUnit->name ?? '',
                        'short_name' => $p->baseUnit->short_name ?? '',
                    ],
                    'conversions'   => $conversions,
                    'category_id'   => $p->category_id,
                    'category'      => $p->category->name ?? 'Uncategorised',
                    'taxRate'       => $p->taxRate ? (float)$p->taxRate->rate : 0,
                    'taxName'       => $p->taxRate ? $p->taxRate->name : '',
                    'image'         => $p->image,
                ];
            });

        $categories = Category::orderBy('name')->get();
        $taxRates   = TaxRate::where('is_active', true)->orderBy('rate')->get();
        $shift      = auth()->user()->activeShift();
        $settings   = BusinessSetting::instance();

        return view('livewire.pos-terminal', compact('products', 'categories', 'taxRates', 'shift', 'settings'))
            ->layout('layouts.pos');
    }
}
