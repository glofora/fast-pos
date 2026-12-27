<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\InventoryLedger;
use App\Models\StockBatch;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoFinancialsSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('Demo data is restricted to development and tests.');
        }
        $this->seedDemo();
    }

    private function seedDemo(): void
    {
        // 1. Find or create admin user to authenticate
        $admin = User::where('role', 'admin')->first();
        if (!$admin) {
            $admin = User::factory()->create([
                'name'     => 'Admin User',
                'email'    => 'admin@pos.test',
                'password' => bcrypt(\Illuminate\Support\Str::random(48)),
                'role'     => 'admin',
                'store_id' => 1,
            ]);
        }

        // Authenticate so BelongsToStore works automatically
        auth()->login($admin);

        // 2. Clear existing transactional data for this store/user to start fresh
        $storeId = $admin->store_id;

        DB::transaction(function () use ($storeId, $admin) {
            // Delete sales & items
            $saleIds = Sale::pluck('id');
            SaleItem::whereIn('sale_id', $saleIds)->delete();
            Sale::where('user_id', $admin->id)->delete();

            // Delete shifts
            Shift::where('user_id', $admin->id)->delete();

            // Delete stock movements of type purchase/sale
            InventoryLedger::where('user_id', $admin->id)->delete();
            StockBatch::where('store_id', $storeId)->delete();
        });

        // 3. Make sure we have active products
        $products = Product::where('is_active', true)->get();
        if ($products->isEmpty()) {
            return;
        }

        // 4. Generate data over the last 30 days
        $now = Carbon::now();
        $stockManager = app(\App\Services\StockManager::class);
        
        // Let's create shifts, purchases, and sales
        for ($day = 30; $day >= 0; $day--) {
            // Create a shift every 2 days
            if ($day % 2 !== 0) {
                continue;
            }

            $date = (clone $now)->subDays($day)->setTime(9, 0, 0);
            
            // Create Shift
            $shift = Shift::create([
                'user_id' => $admin->id,
                'opened_at' => $date,
                'closed_at' => (clone $date)->addHours(10),
                'opening_balance' => 1000.00,
                'cash_sales' => 0,
                'digital_sales' => 0,
                'status' => 'closed',
                'actual_closing_balance' => 1000.00,
                'notes' => 'EOD Shift Closing',
            ]);

            // Create purchases (stock intakes) on this day for a few random products
            $purchaseCount = rand(2, 5);
            $purchasedProducts = $products->random($purchaseCount);
            
            foreach ($purchasedProducts as $product) {
                $qty = rand(10, 50); // in base units (e.g. 10 to 50 kg/ltr/pcs)
                
                // Add Stock via StockManager
                $stockManager->addStock(
                    productId: $product->id,
                    quantity: $qty,
                    unitId: $product->base_unit_id,
                    note: 'Intake from supplier',
                    sourceType: 'purchase'
                );
            }

            // Create 5 to 12 sales on this day
            $salesCount = rand(5, 12);
            $cashSales = 0;
            $digitalSales = 0;

            for ($s = 0; $s < $salesCount; $s++) {
                $saleTime = (clone $date)->addMinutes(rand(30, 500));
                
                // Select 1 to 4 random products
                $itemCount = rand(1, 4);
                $saleProducts = $products->random($itemCount);

                $subtotal = 0;
                $taxAmount = 0;
                $discountAmount = rand(0, 1) ? rand(5, 20) : 0;
                
                $itemsToCreate = [];

                foreach ($saleProducts as $product) {
                    $baseUnit = $product->baseUnit ? $product->baseUnit->short_name : 'pcs';
                    if (in_array($baseUnit, ['kg', 'ltr', 'dozen'])) {
                        $qty = rand(2, 25) / 10.0; // 0.2 to 2.5 kg/ltr/dozen
                    } elseif (in_array($baseUnit, ['g', 'ml'])) {
                        $qty = rand(200, 1500); // 200 to 1500 g/ml
                    } else {
                        $qty = rand(1, 5); // 1 to 5 pieces/bottles
                    }
                    $price = $product->selling_price;
                    $totalPrice = $price * $qty;
                    
                    // Tax calculation
                    $rate = $product->taxRate ? $product->taxRate->rate : 0;
                    $itemTax = ($totalPrice * $rate) / 100;

                    $subtotal += $totalPrice;
                    $taxAmount += $itemTax;

                    $itemsToCreate[] = [
                        'product_id' => $product->id,
                        'quantity' => $qty,
                        'unit_price' => $price,
                        'total_price' => $totalPrice + $itemTax,
                        'unit_id' => $product->base_unit_id,
                        'created_at' => $saleTime,
                        'updated_at' => $saleTime,
                    ];
                }

                $totalAmount = max(0, $subtotal + $taxAmount - $discountAmount);
                $paymentMethod = collect(['cash', 'card', 'upi'])->random();

                // Create Sale
                $sale = Sale::create([
                    'shift_id' => $shift->id,
                    'user_id' => $admin->id,
                    'total_amount' => $totalAmount,
                    'tax_amount' => $taxAmount,
                    'discount_amount' => $discountAmount,
                    'payment_method' => $paymentMethod,
                    'paid_at' => $saleTime,
                    'created_at' => $saleTime,
                    'updated_at' => $saleTime,
                ]);

                foreach ($itemsToCreate as $item) {
                    $item['sale_id'] = $sale->id;
                    SaleItem::create($item);

                    // Deduct stock using the batch-aware manager
                    $stockManager->deductStock(
                        productId: $item['product_id'],
                        quantity: $item['quantity'],
                        unitId: $item['unit_id'],
                        note: "Sale #{$sale->id}",
                        sourceType: 'sale',
                        sourceId: $sale->id
                    );
                }

                if ($paymentMethod === 'cash') {
                    $cashSales += $totalAmount;
                } else {
                    $digitalSales += $totalAmount;
                }
            }

            // Update shift totals
            $shift->update([
                'cash_sales' => $cashSales,
                'digital_sales' => $digitalSales,
                'expected_closing_balance' => 1000.00 + $cashSales,
                'actual_closing_balance' => 1000.00 + $cashSales,
                'cash_discrepancy' => 0.00,
            ]);
        }
    }
}
