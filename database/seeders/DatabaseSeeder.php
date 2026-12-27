<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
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
        // Create default store
        $store = \App\Models\Store::firstOrCreate(['id' => 1], [
            'name' => 'Fruit & Veggie Paradise',
            'owner_name' => 'Admin Owner',
            'phone' => '+91 98765 43210',
            'email' => 'admin@pos.test',
            'is_active' => true,
        ]);

        // Create admin user under store 1
        $admin = User::factory()->create([
            'name'     => 'Admin User',
            'email'    => 'admin@pos.test',
            'password' => bcrypt(\Illuminate\Support\Str::random(48)),
            'role'     => 'admin',
            'store_id' => $store->id,
        ]);

        // Log in the admin user so all subsequent creations are automatically associated with store_id = 1 via the BelongsToStore trait
        auth()->login($admin);

        // Create super admin user (outside any store) if it doesn't already exist
        if (!User::withoutGlobalScopes()->where('email', 'superadmin@pos.test')->exists()) {
            User::factory()->create([
                'name'     => 'Super Admin',
                'email'    => 'superadmin@pos.test',
                'password' => bcrypt(\Illuminate\Support\Str::random(48)),
                'role'     => 'superadmin',
                'store_id' => null,
            ]);
        }

        // Create business settings
        BusinessSetting::create([
            'shop_name' => 'Fruit & Veggie Paradise',
            'address' => '123 Market Road, Sector 4',
            'city' => 'New Delhi',
            'state' => 'Delhi',
            'phone' => '+91 98765 43210',
            'email' => 'contact@fruitparadise.test',
            'gstin' => '07AAAAA1111A1Z1',
            'currency_symbol' => '₹',
            'currency_code' => 'INR',
            'receipt_footer' => 'Thank you for supporting organic farming!',
            'show_gstin_on_receipt' => true,
            'store_id' => $store->id,
        ]);

        // Create tax rates / GST Slabs
        $gst0 = TaxRate::create(['name' => 'GST 0%', 'rate' => 0.00, 'type' => 'percentage', 'is_default' => true]);
        $gst5 = TaxRate::create(['name' => 'GST 5%', 'rate' => 5.00, 'type' => 'percentage', 'is_default' => false]);
        $gst12 = TaxRate::create(['name' => 'GST 12%', 'rate' => 12.00, 'type' => 'percentage', 'is_default' => false]);
        $gst18 = TaxRate::create(['name' => 'GST 18%', 'rate' => 18.00, 'type' => 'percentage', 'is_default' => false]);
        $gst28 = TaxRate::create(['name' => 'GST 28%', 'rate' => 28.00, 'type' => 'percentage', 'is_default' => false]);

        // Create cashier user
        User::factory()->create([
            'name'     => 'Cashier One',
            'email'    => 'cashier@pos.test',
            'password' => bcrypt(\Illuminate\Support\Str::random(48)),
            'role'     => 'cashier',
            'store_id' => $store->id,
        ]);

        // Customers
        Customer::create([
            'name' => 'Rahul Sharma',
            'phone' => '9876543211',
            'email' => 'rahul@gmail.test',
            'address' => 'H.No. 42, Block B, New Delhi',
            'credit_balance' => 250.00,
            'loyalty_points' => 120,
        ]);

        Customer::create([
            'name' => 'Priya Patel',
            'phone' => '9876543212',
            'email' => 'priya@yahoo.test',
            'address' => 'Flat 104, Sunrise Apts, New Delhi',
            'credit_balance' => 0.00,
            'loyalty_points' => 450,
        ]);

        // Categories
        $fruits      = Category::create(['name' => 'Fruits',      'slug' => 'fruits']);
        $vegetables  = Category::create(['name' => 'Vegetables',  'slug' => 'vegetables']);
        $dairy       = Category::create(['name' => 'Dairy',       'slug' => 'dairy']);
        $grains      = Category::create(['name' => 'Grains',      'slug' => 'grains']);
        $beverages   = Category::create(['name' => 'Beverages',   'slug' => 'beverages']);

        // Brands
        $localBrand  = Brand::create(['name' => 'Local Farm',   'slug' => 'local-farm']);
        $organicBrand = Brand::create(['name' => 'Organic Best', 'slug' => 'organic-best']);

        // Seed Units
        $g = \App\Models\Unit::firstOrCreate(['short_name' => 'g'], ['name' => 'Gram']);
        $kg = \App\Models\Unit::firstOrCreate(['short_name' => 'kg'], ['name' => 'Kilogram']);
        $ml = \App\Models\Unit::firstOrCreate(['short_name' => 'ml'], ['name' => 'Milliliter']);
        $ltr = \App\Models\Unit::firstOrCreate(['short_name' => 'ltr'], ['name' => 'Liter']);
        $pcs = \App\Models\Unit::firstOrCreate(['short_name' => 'pcs'], ['name' => 'Piece']);
        $box = \App\Models\Unit::firstOrCreate(['short_name' => 'box'], ['name' => 'Box']);
        $pack = \App\Models\Unit::firstOrCreate(['short_name' => 'pack'], ['name' => 'Pack']);
        $dozen = \App\Models\Unit::firstOrCreate(['short_name' => 'dozen'], ['name' => 'Dozen']);
        $bottle = \App\Models\Unit::firstOrCreate(['short_name' => 'bottle'], ['name' => 'Bottle']);

        // Seed Global unit conversions
        \App\Models\UnitConversion::firstOrCreate([
            'product_id' => null,
            'from_unit_id' => $kg->id,
            'to_unit_id' => $g->id,
        ], [
            'operator' => 'multiply',
            'factor' => 1000.0,
        ]);

        \App\Models\UnitConversion::firstOrCreate([
            'product_id' => null,
            'from_unit_id' => $ltr->id,
            'to_unit_id' => $ml->id,
        ], [
            'operator' => 'multiply',
            'factor' => 1000.0,
        ]);

        \App\Models\UnitConversion::firstOrCreate([
            'product_id' => null,
            'from_unit_id' => $dozen->id,
            'to_unit_id' => $pcs->id,
        ], [
            'operator' => 'multiply',
            'factor' => 12.0,
        ]);

        // Products
        $products = [
            ['name' => 'Apple (Red)',      'sku' => 'FRT001', 'barcode' => '1000000001', 'category_id' => $fruits->id,     'brand_id' => $localBrand->id,   'tax_rate_id' => $gst0->id,  'hsn_code' => '08081000', 'cost_price' => 60,  'selling_price' => 100, 'stock_quantity' => 50,  'unit' => 'kg'],
            ['name' => 'Banana',           'sku' => 'FRT002', 'barcode' => '1000000002', 'category_id' => $fruits->id,     'brand_id' => $localBrand->id,   'tax_rate_id' => $gst0->id,  'hsn_code' => '08039010', 'cost_price' => 20,  'selling_price' => 40,  'stock_quantity' => 80,  'unit' => 'dozen'],
            ['name' => 'Mango (Alphonso)', 'sku' => 'FRT003', 'barcode' => '1000000003', 'category_id' => $fruits->id,     'brand_id' => $organicBrand->id, 'tax_rate_id' => $gst0->id,  'hsn_code' => '08045020', 'cost_price' => 80,  'selling_price' => 150, 'stock_quantity' => 30,  'unit' => 'kg'],
            ['name' => 'Orange',           'sku' => 'FRT004', 'barcode' => '1000000004', 'category_id' => $fruits->id,     'brand_id' => null,              'tax_rate_id' => $gst0->id,  'hsn_code' => '08051000', 'cost_price' => 40,  'selling_price' => 70,  'stock_quantity' => 60,  'unit' => 'kg'],
            ['name' => 'Grapes (Black)',   'sku' => 'FRT005', 'barcode' => '1000000005', 'category_id' => $fruits->id,     'brand_id' => $localBrand->id,   'tax_rate_id' => $gst0->id,  'hsn_code' => '08061000', 'cost_price' => 90,  'selling_price' => 130, 'stock_quantity' => 20,  'unit' => 'kg'],
            ['name' => 'Tomato',           'sku' => 'VEG001', 'barcode' => '2000000001', 'category_id' => $vegetables->id, 'brand_id' => $localBrand->id,   'tax_rate_id' => $gst0->id,  'hsn_code' => '07020000', 'cost_price' => 20,  'selling_price' => 40,  'stock_quantity' => 100, 'unit' => 'kg'],
            ['name' => 'Potato',           'sku' => 'VEG002', 'barcode' => '2000000002', 'category_id' => $vegetables->id, 'brand_id' => null,              'tax_rate_id' => $gst0->id,  'hsn_code' => '07019000', 'cost_price' => 15,  'selling_price' => 30,  'stock_quantity' => 150, 'unit' => 'kg'],
            ['name' => 'Onion',            'sku' => 'VEG003', 'barcode' => '2000000003', 'category_id' => $vegetables->id, 'brand_id' => null,              'tax_rate_id' => $gst0->id,  'hsn_code' => '07031010', 'cost_price' => 25,  'selling_price' => 50,  'stock_quantity' => 5,   'unit' => 'kg'],
            ['name' => 'Carrot',           'sku' => 'VEG004', 'barcode' => '2000000004', 'category_id' => $vegetables->id, 'brand_id' => $localBrand->id,   'tax_rate_id' => $gst0->id,  'hsn_code' => '07061000', 'cost_price' => 30,  'selling_price' => 60,  'stock_quantity' => 40,  'unit' => 'kg'],
            ['name' => 'Milk (Full Cream)','sku' => 'DRY001', 'barcode' => '3000000001', 'category_id' => $dairy->id,      'brand_id' => $organicBrand->id, 'tax_rate_id' => $gst5->id,  'hsn_code' => '04012000', 'cost_price' => 50,  'selling_price' => 70,  'stock_quantity' => 30,  'unit' => 'ltr'],
            ['name' => 'Curd',             'sku' => 'DRY002', 'barcode' => '3000000002', 'category_id' => $dairy->id,      'brand_id' => $localBrand->id,   'tax_rate_id' => $gst5->id,  'hsn_code' => '04039010', 'cost_price' => 35,  'selling_price' => 50,  'stock_quantity' => 3,   'unit' => 'kg'],
            ['name' => 'Basmati Rice',     'sku' => 'GRN001', 'barcode' => '4000000001', 'category_id' => $grains->id,     'brand_id' => $organicBrand->id, 'tax_rate_id' => $gst0->id,  'hsn_code' => '10063020', 'cost_price' => 70,  'selling_price' => 100, 'stock_quantity' => 200, 'unit' => 'kg'],
            ['name' => 'Wheat Flour',      'sku' => 'GRN002', 'barcode' => '4000000002', 'category_id' => $grains->id,     'brand_id' => null,              'tax_rate_id' => $gst0->id,  'hsn_code' => '11010000', 'cost_price' => 30,  'selling_price' => 50,  'stock_quantity' => 100, 'unit' => 'kg'],
            ['name' => 'Orange Juice',     'sku' => 'BEV001', 'barcode' => '5000000001', 'category_id' => $beverages->id,  'brand_id' => $organicBrand->id, 'tax_rate_id' => $gst12->id, 'hsn_code' => '20091200', 'cost_price' => 80,  'selling_price' => 120, 'stock_quantity' => 25,  'unit' => 'ltr'],
            ['name' => 'Mineral Water',    'sku' => 'BEV002', 'barcode' => '5000000002', 'category_id' => $beverages->id,  'brand_id' => null,              'tax_rate_id' => $gst18->id, 'hsn_code' => '22011010', 'cost_price' => 12,  'selling_price' => 20,  'stock_quantity' => 4,   'unit' => 'bottle'],
        ];

        // Fetch units map
        $unitMap = \App\Models\Unit::pluck('id', 'short_name')->toArray();

        foreach ($products as $p) {
            $oldUnit = strtolower(trim($p['unit']));
            unset($p['unit']);

            $baseUnitShort = 'pcs';
            $multiplier = 1;

            if ($oldUnit === 'kg') {
                $baseUnitShort = 'kg';
                $multiplier = 1;
            } elseif ($oldUnit === 'ltr') {
                $baseUnitShort = 'ml';
                $multiplier = 1000;
            } elseif ($oldUnit === 'dozen') {
                $baseUnitShort = 'pcs';
                $multiplier = 12;
            } elseif ($oldUnit === 'bottle') {
                $baseUnitShort = 'bottle';
                $multiplier = 1;
            }

            $baseUnitId = $unitMap[$baseUnitShort] ?? $unitMap['pcs'];

            $stockQuantity = (int) round($p['stock_quantity'] * $multiplier);
            unset($p['stock_quantity']);

            $costPricePerBaseUnit = (float) ($p['cost_price'] / $multiplier);
            $sellingPricePerBaseUnit = (float) ($p['selling_price'] / $multiplier);
            unset($p['cost_price'], $p['selling_price']);

            $product = Product::create(array_merge($p, [
                'base_unit_id' => $baseUnitId,
                'stock_balance' => $stockQuantity,
                'cost_price' => $costPricePerBaseUnit,
                'selling_price' => $sellingPricePerBaseUnit,
                'is_active' => true,
                'unit' => $baseUnitShort,
            ]));

            if ($stockQuantity > 0) {
                // Seed initial batch
                \App\Models\StockBatch::create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'batch_number' => 'BAT-' . strtoupper(uniqid()),
                    'quantity' => $stockQuantity,
                    'initial_quantity' => $stockQuantity,
                    'cost_price' => $product->cost_price,
                    'expiry_date' => now()->addDays(rand(30, 365)),
                ]);

                // Seed initial ledger entry
                \App\Models\InventoryLedger::create([
                    'store_id' => $store->id,
                    'product_id' => $product->id,
                    'user_id' => $admin->id,
                    'quantity_delta' => $stockQuantity,
                    'balance_after' => $stockQuantity,
                    'source_type' => 'adjustment',
                    'note' => 'Initial seed stock',
                ]);
            }
        }

        $this->call(InventorySeeder::class);
    }
}
