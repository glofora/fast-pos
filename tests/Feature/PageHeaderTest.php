<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_headers_work_without_a_frontend_build(): void
    {
        $this->app->usePublicPath(storage_path('framework/testing/no-build'));
        $this->get('/forgot-password')->assertOk()->assertSee('site-head')->assertSee('name="email"', false);
        $this->seed();
        $this->actingAs(User::where('role', 'admin')->firstOrFail())
            ->get('/profile')->assertOk()->assertSee('site-head')->assertSee('data-update-uri=', false);
    }

    public function test_shared_header_is_used_outside_checkout_and_sign_in(): void
    {
        $this->withoutVite();
        foreach (['/', '/login', '/superadmin/login', '/demo'] as $path) {
            $this->get($path)->assertOk()->assertDontSee('site-head')
                ->assertSee('class="login-brand"', false)->assertSee('pos_theme');
        }
        foreach (['/docs', '/pricing', '/register-store', '/forgot-password'] as $path) {
            $this->get($path)->assertOk()->assertSee('<header class="site-head">', false);
        }

        $this->seed();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        foreach (['/admin', '/admin/inventory', '/profile', '/shift'] as $path) {
            $this->get($path)->assertOk()->assertSee('<header class="site-head">', false);
        }
        $this->get('/pos')->assertOk()->assertSee('class="pos-topbar"', false)
            ->assertSee('fastpos_held_bills_store_'.auth()->user()->store_id)->assertDontSee('demo_bills_')
            ->assertDontSee('<header class="site-head">', false)->assertSee('popovertarget="register-account"', false)
            ->assertSee('href="'.route('shift.index').'"', false);
    }
}
