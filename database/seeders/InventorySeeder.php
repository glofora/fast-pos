<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxRate;
use App\Models\User;
use App\Models\Store;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\StockBatch;
use App\Models\InventoryLedger;
use Illuminate\Database\Seeder;

class InventorySeeder extends Seeder
{
    public function run(): void
    {
        // Get or create store
        $store = Store::first() ?? Store::create([
            'name' => 'Fruit & Veggie Paradise',
            'owner_name' => 'Admin Owner',
            'phone' => '+91 98765 43210',
            'email' => 'admin@pos.test',
            'is_active' => true,
        ]);

        // Get admin user
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            auth()->login($admin);
        }

        // Get default TaxRate
        $gst0 = TaxRate::where('rate', 0)->first() ?? TaxRate::first();

        // Get or create Categories
        $fruits = Category::firstOrCreate(['slug' => 'fruits'], ['name' => 'Fruits']);
        $vegetables = Category::firstOrCreate(['slug' => 'vegetables'], ['name' => 'Vegetables']);
        $fish = Category::firstOrCreate(['slug' => 'fish'], ['name' => 'Fish']);
        $stationary = Category::firstOrCreate(['slug' => 'stationary'], ['name' => 'Stationary']);

        // Ensure units exist
        $boxUnit = Unit::firstOrCreate(['short_name' => 'box'], ['name' => 'Box']);
        $packUnit = Unit::firstOrCreate(['short_name' => 'pack'], ['name' => 'Pack']);
        $gUnit = Unit::firstOrCreate(['short_name' => 'g'], ['name' => 'Gram']);
        $kgUnit = Unit::firstOrCreate(['short_name' => 'kg'], ['name' => 'Kilogram']);
        $pcsUnit = Unit::firstOrCreate(['short_name' => 'pcs'], ['name' => 'Piece']);

        $unitMap = Unit::pluck('id', 'short_name')->toArray();

        // List of products to seed
        $items = [
            // Fruits
            [
                'name' => 'Banana (1kg Pack)',
                'sku' => 'FRT-BAN-01',
                'barcode' => 'FRTBAN01',
                'category_id' => $fruits->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '08039010',
                'cost_price' => 40.00,       // Cost price for 1 KG (1000g)
                'selling_price' => 60.00,    // Selling price for 1 KG (1000g)
                'stock_quantity' => 100,     // In KG
                'unit' => 'kg'
            ],
            [
                'name' => 'Apple (Red 1kg Pack)',
                'sku' => 'FRT-APL-01',
                'barcode' => 'FRTAPL01',
                'category_id' => $fruits->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '08081000',
                'cost_price' => 100.00,
                'selling_price' => 150.00,
                'stock_quantity' => 50,
                'unit' => 'kg'
            ],
            // Vegetables
            [
                'name' => 'Potato (1kg Pack)',
                'sku' => 'VEG-POT-01',
                'barcode' => 'VEGPOT01',
                'category_id' => $vegetables->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '07019000',
                'cost_price' => 20.00,
                'selling_price' => 35.00,
                'stock_quantity' => 200,
                'unit' => 'kg'
            ],
            [
                'name' => 'Onion (1kg Pack)',
                'sku' => 'VEG-ONN-01',
                'barcode' => 'VEGONN01',
                'category_id' => $vegetables->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '07031010',
                'cost_price' => 25.00,
                'selling_price' => 45.00,
                'stock_quantity' => 150,
                'unit' => 'kg'
            ],
            // Fish
            [
                'name' => 'Salmon Fillet (1kg Pack)',
                'sku' => 'FSH-SAL-01',
                'barcode' => 'FSHSAL01',
                'category_id' => $fish->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '03044100',
                'cost_price' => 600.00,
                'selling_price' => 900.00,
                'stock_quantity' => 30,
                'unit' => 'kg'
            ],
            [
                'name' => 'Tuna Steak (1kg Pack)',
                'sku' => 'FSH-TUN-01',
                'barcode' => 'FSHTUN01',
                'category_id' => $fish->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '03048700',
                'cost_price' => 400.00,
                'selling_price' => 650.00,
                'stock_quantity' => 40,
                'unit' => 'kg'
            ],
            // Stationary (Piece base, Box overrides)
            [
                'name' => 'Blue Ballpoint Pen',
                'sku' => 'STN-PEN-01',
                'barcode' => 'STNPEN01',
                'category_id' => $stationary->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '96081019',
                'cost_price' => 5.00,       // Cost price per Piece (pcs)
                'selling_price' => 10.00,    // Selling price per Piece (pcs)
                'stock_quantity' => 500,     // In Pieces
                'unit' => 'box_10'
            ],
            [
                'name' => 'Gel Pen (Black)',
                'sku' => 'STN-PEN-02',
                'barcode' => 'STNPEN02',
                'category_id' => $stationary->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '96081019',
                'cost_price' => 8.00,
                'selling_price' => 15.00,
                'stock_quantity' => 300,
                'unit' => 'box_12'
            ],
            [
                'name' => 'Notebook A4',
                'sku' => 'STN-NTB-01',
                'barcode' => 'STNNTB01',
                'category_id' => $stationary->id,
                'tax_rate_id' => $gst0->id,
                'hsn_code' => '48201010',
                'cost_price' => 30.00,
                'selling_price' => 50.00,
                'stock_quantity' => 100,
                'unit' => 'box_6'
            ]
        ];

        foreach ($items as $item) {
            $unitType = $item['unit'];
            unset($item['unit']);

            $baseUnitShort = 'pcs';
            $multiplier = 1;
            $hasProductConversion = false;
            $convUnitShort = '';
            $operator = 'multiply';
            $factor = 1;

            if ($unitType === 'kg') {
                // Base unit is Kilograms (kg), price and cost are per kg, and stock is in kg.
                $baseUnitShort = 'kg';
                $multiplier = 1;
            } elseif ($unitType === 'box_10') {
                $baseUnitShort = 'pcs';
                $multiplier = 10;
                $hasProductConversion = true;
                $convUnitShort = 'box';
                $operator = 'multiply';
                $factor = 10;
            } elseif ($unitType === 'box_12') {
                $baseUnitShort = 'pcs';
                $multiplier = 12;
                $hasProductConversion = true;
                $convUnitShort = 'box';
                $operator = 'multiply';
                $factor = 12;
            } elseif ($unitType === 'box_6') {
                $baseUnitShort = 'pcs';
                $multiplier = 6;
                $hasProductConversion = true;
                $convUnitShort = 'box';
                $operator = 'multiply';
                $factor = 6;
            }

            $baseUnitId = $unitMap[$baseUnitShort] ?? $unitMap['pcs'];

            // stock balance in base unit (integer)
            $stockBalance = (int) round($item['stock_quantity'] * $multiplier);
            unset($item['stock_quantity']);

            // Cost and selling prices scaled to base unit
            $costPricePerBaseUnit = (float) ($item['cost_price'] / $multiplier);
            $sellingPricePerBaseUnit = (float) ($item['selling_price'] / $multiplier);
            unset($item['cost_price'], $item['selling_price']);

            // Delete existing product with same SKU/barcode if any to prevent duplicate constraint
            Product::where('sku', $item['sku'])->orWhere('barcode', $item['barcode'])->delete();

            $product = Product::create(array_merge($item, [
                'base_unit_id' => $baseUnitId,
                'stock_balance' => $stockBalance,
                'cost_price' => $costPricePerBaseUnit,
                'selling_price' => $sellingPricePerBaseUnit,
                'is_active' => true,
                'unit' => $baseUnitShort,
            ]));

            // Seed initial batch
            StockBatch::create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'batch_number' => 'BAT-' . strtoupper(uniqid()),
                'quantity' => $stockBalance,
                'initial_quantity' => $stockBalance,
                'cost_price' => $product->cost_price,
                'expiry_date' => now()->addDays(rand(30, 365)),
            ]);

            // Seed initial ledger entry
            InventoryLedger::create([
                'store_id' => $store->id,
                'product_id' => $product->id,
                'user_id' => $admin ? $admin->id : 1,
                'quantity_delta' => $stockBalance,
                'balance_after' => $stockBalance,
                'source_type' => 'adjustment',
                'note' => 'Initial inventory seeder',
            ]);

            if ($hasProductConversion && isset($unitMap[$convUnitShort])) {
                UnitConversion::create([
                    'product_id' => $product->id,
                    'from_unit_id' => $unitMap[$convUnitShort],
                    'to_unit_id' => $product->base_unit_id,
                    'operator' => $operator,
                    'factor' => $factor,
                ]);
            }
        }
    }
}
