<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guests_can_sign_in_at_the_root(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertSee('Sign in to your store register')->assertSessionHas('login_captcha');
    }

    public function test_signed_in_users_still_reach_their_dashboard(): void
    {
        foreach (['admin' => '/admin', 'superadmin' => '/superadmin', 'cashier' => '/shift'] as $role => $path) {
            $this->actingAs(new User(['role' => $role]))->get('/')->assertRedirect($path);
        }
    }
}
