<?php

namespace Tests\Feature;

use App\Livewire\Admin\ShiftAuditLog;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ShiftAuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed');
    }

    public function test_shift_audit_log_page_requires_admin()
    {
        // Explicitly log out the admin that was automatically authenticated during db:seed
        auth()->logout();

        // Guests redirected
        $this->get('/admin/shifts')
            ->assertRedirect('/login');

        // Cashiers blocked (403)
        $cashier = User::where('role', 'cashier')->first();
        $this->actingAs($cashier)
            ->get('/admin/shifts')
            ->assertStatus(403);
    }

    public function test_shift_audit_log_renders_successfully()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        $response = $this->get('/admin/shifts');
        $response->assertStatus(200);

        Livewire::test(ShiftAuditLog::class)
            ->assertSee('Shift audit log');
    }

    public function test_shift_audit_log_filters_work()
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin);

        // Create an open shift and a closed shift with discrepancy
        Shift::create([
            'user_id' => $admin->id,
            'opened_at' => now(),
            'opening_balance' => 100,
            'cash_sales' => 50,
            'status' => 'open',
        ]);

        Shift::create([
            'user_id' => $admin->id,
            'opened_at' => now()->subDay(),
            'closed_at' => now()->subDay()->addHours(8),
            'opening_balance' => 100,
            'cash_sales' => 100,
            'actual_closing_balance' => 220,
            'cash_discrepancy' => 20,
            'status' => 'closed',
            'notes' => 'Shortage or excess test',
        ]);

        // Filter: Open
        Livewire::test(ShiftAuditLog::class)
            ->set('filterStatus', 'open')
            ->assertViewHas('shifts', function ($shifts) {
                return $shifts->count() === 1 && $shifts->first()->status === 'open';
            });

        // Filter: Closed
        Livewire::test(ShiftAuditLog::class)
            ->set('filterStatus', 'closed')
            ->assertViewHas('shifts', function ($shifts) {
                return $shifts->count() === 1 && $shifts->first()->status === 'closed';
            });

        // Filter: Discrepancy (Yes)
        Livewire::test(ShiftAuditLog::class)
            ->set('filterDiscrepancy', 'yes')
            ->assertViewHas('shifts', function ($shifts) {
                return $shifts->count() === 1 && (float)$shifts->first()->cash_discrepancy === 20.00;
            });
    }
}
