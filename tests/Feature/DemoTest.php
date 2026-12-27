<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoTest extends TestCase
{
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
        $this->get('/demo')->assertSee('₹455 revenue')->assertSee('₹360 spent');
        $this->assertGuest();
        $this->post('/demo', ['action' => 'exit'])->assertSessionMissing('demo');
        $this->login('admin');
        $this->get('/demo')->assertSee('₹255 revenue');
    }
}
