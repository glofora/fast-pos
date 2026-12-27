<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoTest extends TestCase
{
    public function test_sample_history_reconciles_and_new_products_can_be_sold_and_restocked(): void
    {
        $this->login('admin');
        $this->get('/demo')->assertSee('24 sales · ₹3295 revenue')->assertSee('Customers (12)')
            ->assertSee('Shifts (6)')->assertSee('Purchases (24)')->assertSee('All categories (6)');
        $store = session('demo');
        $this->assertCount(24, $store['stock']);
        $this->assertSame([18, 12, 8, 5, 14, 9, 17, 12, 17, 9, 6, 9, 15, 8, 20, 16, 18, 17, 11, 27, 17, 28, 12, 8], $store['stock']);
        foreach ($store['shifts'] as $index => $shift) {
            $sales = collect($store['sales'])->where(3, $index + 1);
            $this->assertSame($shift['sales'], $sales->count());
            $this->assertSame($shift['revenue'], $sales->sum(1));
            $this->assertSame($shift['cash'], $sales->where(2, 'Cash')->sum(1));
        }
        $this->post('/demo', ['action' => 'restock', 'product' => 24])->assertSessionHasErrors('product');
        $this->post('/demo', ['action' => 'restock', 'product' => 23])
            ->assertSessionHas('demo.stock.23', 18)->assertSessionHas('demo.purchases.0', [23, 10]);
        $this->post('/demo', ['action' => 'switch']);
        $this->post('/demo', ['action' => 'open']);
        $qty = array_fill(0, 24, 0);
        $qty[23] = 2;
        $this->post('/demo', ['action' => 'checkout', 'customer' => 'Asha', 'payment' => 'UPI', 'qty' => $qty])
            ->assertSessionHas('demo.stock.23', 16)->assertSessionHas('demo.shifts.6.revenue', 260)
            ->assertSessionHas('demo.shifts.6.cash', 0);
        $this->post('/demo', ['action' => 'close']);
        $this->post('/demo', ['action' => 'switch']);
        $this->get('/demo')->assertSee('Shift #7 · Closed')->assertSee('Purchases (25)')->assertSee('₹3555 revenue');
    }

    private function login(string $role): void
    {
        $this->post('/demo', [
            'action' => 'login', 'email' => $role.'@pos.test', 'password' => 'FastPOS-Demo-Only-27',
        ])->assertRedirect('/demo');
        $this->assertGuest();
    }

    public function test_demo_never_authenticates_a_real_user(): void
    {
        $this->get('/login')->assertSee('Try Demo');
        $this->get('/demo')->assertOk()->assertSee('Sign in to demo');
        $this->login('superadmin');
        $this->assertFalse(session()->has('demo'));
        $this->post('/demo', ['action' => 'login', 'email' => 'admin@pos.test', 'password' => 'invalid'])
            ->assertSessionMissing('demo');
        $this->login('admin');
        $this->get('/demo')->assertOk()->assertSee('Admin demo')->assertSee('₹160 spent');
        foreach (['/admin', '/superadmin', '/pos', '/profile', '/shift'] as $url) {
            $this->get($url)->assertRedirect();
        }
        $this->post('/demo', ['action' => 'restock', 'product' => 0])->assertSessionHas('demo.stock.0', 28);
        $this->travel(31)->minutes();
        $this->get('/demo')->assertSessionMissing('demo')->assertSee('Sign in to demo');
    }

    public function test_checkout_and_role_switch_are_confined_to_the_sample_session(): void
    {
        $this->login('cashier');
        $this->post('/demo', ['action' => 'restock', 'product' => 0])->assertForbidden();
        $this->post('/demo', ['action' => 'checkout'])->assertStatus(422);
        $this->post('/demo', ['action' => 'open'])->assertSessionHas('demo.open', true);
        $this->get('/demo')->assertOk()->assertSee('Complete sample sale');
        $sale = ['action' => 'checkout', 'customer' => 'Maya', 'payment' => 'Cash'];
        $this->post('/demo', $sale + ['qty' => [1, 100]])->assertSessionHas('demo.stock.0', 18);
        $this->post('/demo', $sale + ['qty' => [-1]])->assertSessionHasErrors('qty.0');
        $this->post('/demo', $sale + ['qty' => [2, 1]])->assertSessionHas('demo.stock.0', 16)
            ->assertSessionHas('demo.cash', 200);
        $this->post('/demo', ['action' => 'close'])->assertSessionHas('demo.open', false);
        $this->post('/demo', ['action' => 'switch'])->assertSessionHas('demo.role', 'Admin');
        $this->get('/demo')->assertSee('₹3495 revenue')->assertSee('₹360 spent');
        $this->assertGuest();
        $this->post('/demo', ['action' => 'exit'])->assertSessionMissing('demo');
        $this->login('admin');
        $this->get('/demo')->assertSee('₹3295 revenue');
    }
}
