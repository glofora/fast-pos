<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\TaxRate;
use App\Models\User;
use App\Models\Store;
use App\Models\Unit;
use App\Models\UnitConversion;
use App\Models\StockBatch;
use App\Models\InventoryLedger;
use App\Models\Shift;
use App\Services\StockManager;
use App\Services\CheckoutProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryConversionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_weight_based_banana_pricing_and_deduction()
    {
        $admin = User::where('role', 'admin')->first();
        auth()->login($admin);

        // Open shift for the admin user
        Shift::create([
            'user_id' => $admin->id,
            'opened_at' => now(),
            'opening_balance' => 1000.00,
            'status' => 'open',
            'store_id' => $admin->store_id,
        ]);

        $fruits = Category::firstOrCreate(['slug' => 'fruits'], ['name' => 'Fruits']);
        $gst0 = TaxRate::where('rate', 0)->first() ?? TaxRate::first();

        $gUnit = Unit::where('short_name', 'g')->first();
        $kgUnit = Unit::where('short_name', 'kg')->first();

        // Banana: base unit is Grams (g).
        // 100 kg stock is 100,000 g.
        // Selling price is 60.00 per KG, so 0.06 per gram.
        // Cost price is 40.00 per KG, so 0.04 per gram.
        $banana = Product::create([
            'name' => 'Banana (1kg Pack)',
            'sku' => 'TEST-BAN-01',
            'barcode' => 'TESTBAN01',
            'category_id' => $fruits->id,
            'tax_rate_id' => $gst0->id,
            'cost_price' => 0.04,        // Cost price per gram
            'selling_price' => 0.06,     // Selling price per gram
            'stock_balance' => 100000,   // 100,000 g stock (integer)
            'base_unit_id' => $gUnit->id,
            'is_active' => true,
        ]);

        // Seed a global conversion from KG to Grams (handled globally in DatabaseSeeder),
        // but let's make sure it's present.
        UnitConversion::updateOrCreate([
            'product_id' => null,
            'from_unit_id' => $kgUnit->id,
            'to_unit_id' => $gUnit->id,
        ], [
            'operator' => 'multiply',
            'factor' => 1000.0,
        ]);

        // Create initial batch in base unit (100,000 g)
        StockBatch::create([
            'store_id' => $admin->store_id,
            'product_id' => $banana->id,
            'batch_number' => 'BAT-BAN-TEST',
            'quantity' => 100000,
            'initial_quantity' => 100000,
            'cost_price' => 0.04,
            'expiry_date' => now()->addDays(30),
        ]);

        // Test Checkout of 500 grams using the Gram (g) unit
        $payload = [
            [
                'id' => $banana->id,
                'name' => $banana->name,
                'price' => 0.06,  // Price for 1 gram
                'qty' => 500,     // 500 grams
                'unitId' => $gUnit->id,
                'itemDiscount' => 0,
                'taxRate' => 0,
                'taxName' => 'GST 0%',
                'total' => 30.00,
            ]
        ];

        // Process the checkout
        $sale = app(CheckoutProcessor::class)->process(
            cartItems: $payload,
            paymentMethod: 'cash',
            discount: 0,
            cashTendered: 30,
            splitCash: 0,
            splitDigital: 0,
            customerId: null,
            loyaltyPointsEarned: 0,
            loyaltyPointsRedeemed: 0,
            loyaltyPointsRedeemedAmount: 0,
            userId: $admin->id
        );

        $this->assertNotNull($sale);
        $this->assertEquals(30.00, $sale->total_amount);

        // Verify that stock was deducted by exactly 500 grams (new balance: 99,500 g)
        $banana->refresh();
        $this->assertEquals(99500, $banana->stock_balance);

        // Verify that the batch remaining quantity is updated correctly
        $batch = StockBatch::where('batch_number', 'BAT-BAN-TEST')->first();
        $this->assertEquals(99500, $batch->quantity);

        // Verify the inventory ledger entry
        $ledger = InventoryLedger::where('product_id', $banana->id)
            ->where('source_type', 'sale')
            ->first();
        $this->assertNotNull($ledger);
        $this->assertEquals(-500, $ledger->quantity_delta);
        $this->assertEquals(99500, $ledger->balance_after);
    }

    public function test_weight_based_banana_decimal_stock_deduction_and_refund()
    {
        $admin = User::where('role', 'admin')->first();
        auth()->login($admin);

        // Open shift for the admin user
        Shift::create([
            'user_id' => $admin->id,
            'opened_at' => now(),
            'opening_balance' => 1000.00,
            'status' => 'open',
            'store_id' => $admin->store_id,
        ]);

        $fruits = Category::firstOrCreate(['slug' => 'fruits'], ['name' => 'Fruits']);
        $gst0 = TaxRate::where('rate', 0)->first() ?? TaxRate::first();

        $gUnit = Unit::where('short_name', 'g')->first();
        $kgUnit = Unit::where('short_name', 'kg')->first();

        // Banana: base unit is KG.
        // Stock set to 2000.0 kg.
        // Selling price is 60.00 per KG.
        // Cost price is 40.00 per KG.
        $banana = Product::create([
            'name' => 'Banana (Decimal Stock)',
            'sku' => 'TEST-BAN-DECIMAL',
            'barcode' => 'TESTBANDECIMAL',
            'category_id' => $fruits->id,
            'tax_rate_id' => $gst0->id,
            'cost_price' => 40.00,        // Cost price per KG
            'selling_price' => 60.00,     // Selling price per KG
            'stock_balance' => 2000.0,    // 2000.0 kg stock (float)
            'base_unit_id' => $kgUnit->id,
            'is_active' => true,
        ]);

        // Seed a global conversion from KG to Grams
        UnitConversion::updateOrCreate([
            'product_id' => null,
            'from_unit_id' => $kgUnit->id,
            'to_unit_id' => $gUnit->id,
        ], [
            'operator' => 'multiply',
            'factor' => 1000.0,
        ]);

        // Create initial batch in base unit (2000.0 kg)
        StockBatch::create([
            'store_id' => $admin->store_id,
            'product_id' => $banana->id,
            'batch_number' => 'BAT-BAN-DEC-TEST',
            'quantity' => 2000.0,
            'initial_quantity' => 2000.0,
            'cost_price' => 40.00,
            'expiry_date' => now()->addDays(30),
        ]);

        // Test Checkout of 500 grams using the Gram (g) unit
        // Since base unit is KG, 500g should convert to 0.5 KG.
        $payload = [
            [
                'id' => $banana->id,
                'name' => $banana->name,
                'price' => 0.06,  // Price per gram (60.00 / 1000)
                'qty' => 500.0,   // 500 grams
                'unitId' => $gUnit->id,
                'itemDiscount' => 0,
                'taxRate' => 0,
                'taxName' => 'GST 0%',
                'total' => 30.00,
            ]
        ];

        // Process the checkout
        $sale = app(CheckoutProcessor::class)->process(
            cartItems: $payload,
            paymentMethod: 'cash',
            discount: 0,
            cashTendered: 30,
            splitCash: 0,
            splitDigital: 0,
            customerId: null,
            loyaltyPointsEarned: 0,
            loyaltyPointsRedeemed: 0,
            loyaltyPointsRedeemedAmount: 0,
            userId: $admin->id
        );

        $this->assertNotNull($sale);
        $this->assertEquals(30.00, $sale->total_amount);

        // Verify that stock was deducted by exactly 0.5 kg (new balance: 1999.5 kg)
        $banana->refresh();
        $this->assertEquals(1999.5, $banana->stock_balance);

        // Verify that the batch remaining quantity is updated correctly
        $batch = StockBatch::where('batch_number', 'BAT-BAN-DEC-TEST')->first();
        $this->assertEquals(1999.5, $batch->quantity);

        // Verify the inventory ledger entry
        $ledger = InventoryLedger::where('product_id', $banana->id)
            ->where('source_type', 'sale')
            ->first();
        $this->assertNotNull($ledger);
        $this->assertEquals(-0.5, $ledger->quantity_delta);
        $this->assertEquals(1999.5, $ledger->balance_after);

        // Now test Refund of the sale to restore stock back to 2000.0 kg
        $sale->refund();

        $banana->refresh();
        $this->assertEquals(2000.0, $banana->stock_balance);

        // Verify original batch remains at 1999.5
        $batch->refresh();
        $this->assertEquals(1999.5, $batch->quantity);

        // Verify a new return batch was created with 0.5 kg
        $returnBatch = StockBatch::where('product_id', $banana->id)
            ->where('batch_number', '!=', 'BAT-BAN-DEC-TEST')
            ->first();
        $this->assertNotNull($returnBatch);
        $this->assertEquals(0.5, $returnBatch->quantity);

        // Verify return ledger entry
        $returnLedger = InventoryLedger::where('product_id', $banana->id)
            ->where('source_type', 'return')
            ->first();
        $this->assertNotNull($returnLedger);
        $this->assertEquals(0.5, $returnLedger->quantity_delta);
        $this->assertEquals(2000.0, $returnLedger->balance_after);
    }
}
