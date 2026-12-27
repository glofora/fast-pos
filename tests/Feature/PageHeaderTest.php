<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_header_is_used_outside_checkout(): void
    {
        $this->withoutVite();
        foreach (['/', '/login', '/docs', '/pricing', '/register-store', '/superadmin/login', '/forgot-password'] as $path) {
            $this->get($path)->assertOk()->assertSee('<header class="site-head">', false);
        }

        $this->seed();
        $this->actingAs(User::where('role', 'admin')->firstOrFail());
        foreach (['/admin', '/admin/inventory', '/profile', '/shift'] as $path) {
            $this->get($path)->assertOk()->assertSee('<header class="site-head">', false);
        }
        $this->get('/pos')->assertOk()->assertSee('class="pos-topbar"', false)
            ->assertDontSee('site-head')->assertSee('href="'.route('shift.index').'"', false);
    }
}
