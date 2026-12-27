<?php

namespace Tests\Feature;

use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_login_and_expiry(): void
    {
        $this->post('/demo', ['email' => 'admin@pos.test', 'password' => 'invalid'])->assertSessionMissing('demo_id');
        $this->post('/demo', ['email' => 'cashier@pos.test', 'password' => 'FastPOS-Demo-Only-27'])->assertRedirect('/shift');
        $this->get('/admin')->assertForbidden();
        $this->get('/superadmin')->assertForbidden();
        $this->withSession(['demo_until' => time() - 1])->get('/shift')->assertRedirect('/demo');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_real_store_pages_and_role_boundaries(): void
    {
        $this->withoutExceptionHandling();
        $this->get('/demo')->assertOk();
        $this->post('/demo', ['email' => 'admin@pos.test', 'password' => 'FastPOS-Demo-Only-27'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Switch to cashier');
        $this->get('/admin/users')->assertOk()->assertSee('read-only');
        $this->get('/admin/inventory')->assertOk()->assertSee('Apples');
        $this->get('/pos')->assertOk()->assertSee('demo_bills_'.session('demo_id'))->assertDontSee('fastpos_held_bills_store_');
        $this->post('/demo/switch')->assertRedirect('/shift');
        $this->get('/shift')->assertOk()->assertSee('Switch to admin');
        $this->get('/pos')->assertRedirect('/shift');
        $this->post('/logout')->assertRedirect('/demo');
        $this->assertGuest();
        $this->assertFalse(Store::where('email', Store::TRAINING_EMAIL)->exists());
    }
}
