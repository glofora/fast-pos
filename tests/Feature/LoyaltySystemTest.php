<?php

namespace Tests\Feature;

use App\Livewire\Admin\BusinessSettings as BusinessSettingsComponent;
use App\Livewire\PosTerminal;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LoyaltySystemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $cashier;
    protected Shift $openShift;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');

        $this->admin = User::where('role', 'admin')->first();
        $this->cashier = User::where('role', 'cashier')->first();

        // Get seeded category or create one
        $this->category = Category::first() ?: Category::create(['name' => 'General', 'store_id' => 1]);

        // Open a shift for checkout tests
        $this->openShift = Shift::create([
            'user_id' => $this->cashier->id,
            'opened_at' => now(),
            'opening_balance' => 1000.00,
            'status' => 'open',
            'store_id' => 1,
        ]);
    }

    public function test_business_settings_can_persist_loyalty_configs()
    {
        $this->actingAs($this->admin);

        Livewire::test(BusinessSettingsComponent::class)
            ->set('enableLoyalty', true)
            ->set('loyaltyEarnRate', 2.50)
            ->set('loyaltyRedeemRate', 0.50)
            ->set('loyaltyMinRedemptionPoints', 10.00)
            ->call('saveBusiness');

        $settings = BusinessSetting::instance();
        $this->assertTrue($settings->enable_loyalty);
        $this->assertEquals(2.50, (float)$settings->loyalty_earn_rate);
        $this->assertEquals(0.50, (float)$settings->loyalty_redeem_rate);
        $this->assertEquals(10.00, (float)$settings->loyalty_min_redemption_points);
    }

    public function test_checkout_accrues_loyalty_points_correctly()
    {
        $this->actingAs($this->cashier);

        // Configure loyalty settings
        BusinessSetting::instance()->update([
            'enable_loyalty' => true,
            'loyalty_earn_rate' => 1.00, // 1 point per ₹100
        ]);

        $customer = Customer::create([
            'name' => 'John Doe',
            'phone' => '1234567890',
            'loyalty_points' => 10.00,
            'store_id' => 1,
        ]);

        $product = Product::create([
            'name' => 'Milk Pack',
            'sku' => 'MILK-1',
            'barcode' => '88888',
            'selling_price' => 200.00,
            'cost_price' => 150.00,
            'stock_balance' => 20,
            'unit' => 'pcs',
            'category_id' => $this->category->id,
            'store_id' => 1,
        ]);

        // Cart total ₹200. With 1 pt per ₹100, they earn 2 pts.
        $cartItems = [[
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float)$product->selling_price,
            'qty' => 1,
            'itemDiscount' => 0,
            'taxRate' => 0,
            'taxName' => 'No Tax',
            'total' => 200.00
        ]];

        Livewire::test(PosTerminal::class)
            ->call('checkout', $cartItems, 'cash', 0.00, 200.00, 200.00, 0.00, $customer->id, 2.00, 0.00, 0.00)
            ->assertDispatched('checkout-complete');

        // Points should increment by 2
        $customer->refresh();
        $this->assertEquals(12.00, (float)$customer->loyalty_points);

        // Sale should record points earned
        $sale = Sale::latest()->first();
        $this->assertEquals(2.00, (float)$sale->loyalty_points_earned);
        $this->assertEquals(0.00, (float)$sale->loyalty_points_redeemed);
    }

    public function test_checkout_redeems_loyalty_points_correctly()
    {
        $this->actingAs($this->cashier);

        // Configure loyalty settings
        BusinessSetting::instance()->update([
            'enable_loyalty' => true,
            'loyalty_earn_rate' => 1.00,
            'loyalty_redeem_rate' => 1.00, // 1 point = ₹1
        ]);

        $customer = Customer::create([
            'name' => 'Jane Smith',
            'phone' => '0987654321',
            'loyalty_points' => 50.00,
            'store_id' => 1,
        ]);

        $product = Product::create([
            'name' => 'Snacks',
            'sku' => 'SNACK-1',
            'barcode' => '77777',
            'selling_price' => 100.00,
            'cost_price' => 60.00,
            'stock_balance' => 10,
            'unit' => 'pcs',
            'category_id' => $this->category->id,
            'store_id' => 1,
        ]);

        // Cart is ₹100. Redeem 30 points (value = ₹30). Net total = ₹70.
        // Earning rate is 1% of net total (₹70) => 0.70 pts.
        $cartItems = [[
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float)$product->selling_price,
            'qty' => 1,
            'itemDiscount' => 0,
            'taxRate' => 0,
            'taxName' => 'No Tax',
            'total' => 100.00
        ]];

        Livewire::test(PosTerminal::class)
            ->call('checkout', $cartItems, 'cash', 0.00, 70.00, 70.00, 0.00, $customer->id, 999, 30.00, 999)
            ->assertDispatched('checkout-complete');

        // Points should decrease by 30 and increase by 0.70 => 50 - 30 + 0.70 = 20.70
        $customer->refresh();
        $this->assertEquals(20.70, (float)$customer->loyalty_points);

        // Sale should record both earned and redeemed points
        $sale = Sale::latest()->first();
        $this->assertEquals(70.00, (float)$sale->total_amount);
        $this->assertEquals(0.70, (float)$sale->loyalty_points_earned);
        $this->assertEquals(30.00, (float)$sale->loyalty_points_redeemed);
        $this->assertEquals(30.00, (float)$sale->loyalty_points_redeemed_amount);
    }

    public function test_refund_reverses_loyalty_points()
    {
        $this->actingAs($this->admin);

        $customer = Customer::create([
            'name' => 'Alice Cooper',
            'phone' => '1112223334',
            'loyalty_points' => 100.00,
            'store_id' => 1,
        ]);

        $sale = Sale::create([
            'shift_id' => $this->openShift->id,
            'user_id' => $this->admin->id,
            'customer_id' => $customer->id,
            'total_amount' => 150.00,
            'tax_amount' => 0,
            'discount_amount' => 50.00,
            'payment_method' => 'cash',
            'loyalty_points_earned' => 1.50,
            'loyalty_points_redeemed' => 50.00,
            'loyalty_points_redeemed_amount' => 50.00,
            'store_id' => 1,
            'paid_at' => now(),
        ]);

        // Customer's actual points before refund = 100
        // Refund should:
        // - Deduct points earned (1.50)
        // - Restore points redeemed (50.00)
        // Expected new points = 100 - 1.50 + 50.00 = 148.50
        $sale->refund();

        $customer->refresh();
        $this->assertEquals(148.50, (float)$customer->loyalty_points);
        $this->assertTrue($sale->fresh()->is_refunded);
    }
}
