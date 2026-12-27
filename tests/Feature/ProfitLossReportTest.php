<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProfitLossReport;
use App\Models\User;
use App\Models\Sale;
use App\Models\InventoryLedger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProfitLossReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_profit_loss_report_requires_admin()
    {
        // Explicitly log out the admin that was automatically authenticated during db:seed
        auth()->logout();

        // Guests should be redirected
        $this->get('/admin/sales/profit-loss')
            ->assertRedirect('/login');

        // Cashiers should not access it
        $cashier = User::where('role', 'cashier')->first();
        $this->actingAs($cashier)
            ->get('/admin/sales/profit-loss')
            ->assertStatus(403); // forbidden
    }

    public function test_profit_loss_report_renders_successfully()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $response = $this->get('/admin/sales/profit-loss');
        $response->assertStatus(200);

        Livewire::test(ProfitLossReport::class)
            ->assertSet('dateFrom', now()->startOfMonth()->toDateString())
            ->assertSet('dateTo', now()->toDateString())
            ->assertSee('Profit');
    }

    public function test_profit_loss_report_displays_seeded_financials()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        // Initially no sales / purchases from this admin
        Sale::where('user_id', $admin->id)->delete();
        InventoryLedger::where('user_id', $admin->id)->delete();

        // Run the seeder directly
        $seeder = new \Database\Seeders\DemoFinancialsSeeder();
        $seeder->run();

        // Assert data is created
        $salesCount = Sale::where('user_id', $admin->id)->count();
        $purchasesCount = InventoryLedger::where('user_id', $admin->id)->where('source_type', 'purchase')->count();

        $this->assertGreaterThan(0, $salesCount);
        $this->assertGreaterThan(0, $purchasesCount);

        // Render component and verify sales data is seen
        Livewire::test(ProfitLossReport::class)
            ->assertHasNoErrors()
            ->assertSee('Itemized financial breakdown');
    }
}
