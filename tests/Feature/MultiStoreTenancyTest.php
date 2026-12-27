<?php

namespace Tests\Feature;

use App\Livewire\RegisterStore;
use App\Livewire\SuperAdminDashboard;
use App\Models\BusinessSetting;
use App\Models\PrinterSetting;
use App\Models\Store;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiStoreTenancyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed default store and data so the test database is initialized correctly
        $this->artisan('db:seed');
    }

    public function test_store_registration_flow()
    {
        $component = Livewire::test(RegisterStore::class);
        $correctAnswer = session('store_captcha');

        $component
            ->set('storeName', 'Organic Oasis')
            ->set('ownerName', 'Alice Green')
            ->set('phone', '+91 99999 88888')
            ->set('whatsappNumber', '+91 99999 88888')
            ->set('email', 'alice@oasis.com')
            ->set('password', 'password')
            ->set('userCaptchaInput', $correctAnswer)
            ->call('register')
            ->assertHasNoErrors()
            ->assertSet('successMessage', "Store 'Organic Oasis' is registered");

        // Assert store and user creation
        $store = Store::where('email', 'alice@oasis.com')->first();
        $this->assertNotNull($store);
        $this->assertEquals('Organic Oasis', $store->name);
        $this->assertEquals('+91 99999 88888', $store->whatsapp_number);
        $this->assertFalse((bool)$store->is_active);

        $user = User::withoutGlobalScopes()->where('email', 'alice@oasis.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('admin', $user->role);
        $this->assertEquals($store->id, $user->store_id);

        // Assert default business settings
        $businessSetting = BusinessSetting::withoutGlobalScopes()->where('store_id', $store->id)->first();
        $this->assertNotNull($businessSetting);
        $this->assertEquals('Organic Oasis', $businessSetting->shop_name);

        // Assert default tax rate
        $taxRate = TaxRate::withoutGlobalScopes()->where('store_id', $store->id)->first();
        $this->assertNotNull($taxRate);
        $this->assertEquals('GST 0%', $taxRate->name);

        // Assert default printer settings
        $printerSetting = PrinterSetting::withoutGlobalScopes()->where('store_id', $store->id)->first();
        $this->assertNotNull($printerSetting);
        $this->assertEquals('thermal_80mm', $printerSetting->type);
    }

    public function test_store_registration_fails_on_incorrect_captcha()
    {
        $component = Livewire::test(RegisterStore::class);
        $incorrectAnswer = (int)session('store_captcha') + 5;

        $component
            ->set('storeName', 'Failing Store')
            ->set('ownerName', 'Bob Smith')
            ->set('phone', '+91 99999 77777')
            ->set('email', 'bob@failing.com')
            ->set('password', 'password')
            ->set('userCaptchaInput', $incorrectAnswer)
            ->call('register')
            ->assertHasErrors(['userCaptchaInput']);

        // Assert store not created
        $store = Store::where('email', 'bob@failing.com')->first();
        $this->assertNull($store);
    }

    public function test_store_registration_fails_on_honeypot()
    {
        $component = Livewire::test(RegisterStore::class);
        $correctAnswer = session('store_captcha');

        $component
            ->set('storeName', 'Spam Store')
            ->set('ownerName', 'Bot User')
            ->set('phone', '0000000000')
            ->set('email', 'bot@spam.com')
            ->set('password', 'password')
            ->set('honeypot', 'spambot')
            ->set('userCaptchaInput', $correctAnswer)
            ->call('register')
            ->assertHasErrors(['storeName']);

        // Assert store not created
        $store = Store::where('email', 'bot@spam.com')->first();
        $this->assertNull($store);
    }

    public function test_deactivated_store_login_block()
    {
        // 1. Create a store and owner user
        $store = Store::create([
            'name' => 'Organic Oasis',
            'owner_name' => 'Alice Green',
            'phone' => '+91 99999 88888',
            'email' => 'alice@oasis.com',
            'is_active' => true,
        ]);

        $user = User::create([
            'name' => 'Alice Green',
            'email' => 'alice@oasis.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'store_id' => $store->id,
        ]);

        // Logout any user authenticated during seeding
        auth()->logout();

        // 2. Try logging in (should succeed)
        $response = $this->withSession(['login_captcha' => 12])->post('/login', [
            'email' => 'alice@oasis.com',
            'password' => 'password',
            'captcha' => 12,
        ]);
        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        // Logout
        $this->post('/logout');
        $this->assertGuest();

        // 3. Deactivate store
        $store->update(['is_active' => false]);

        // 4. Try logging in again (should fail)
        $response = $this->withSession(['login_captcha' => 12])->post('/login', [
            'email' => 'alice@oasis.com',
            'password' => 'password',
            'captcha' => 12,
        ]);
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_super_admin_dashboard_can_toggle_store_status()
    {
        $superadmin = User::withoutGlobalScopes()->where('email', 'superadmin@pos.test')->first();
        $this->assertNotNull($superadmin);

        // Create a store to toggle
        $store = Store::create([
            'name' => 'Test Store',
            'owner_name' => 'Test Owner',
            'phone' => '1234567890',
            'email' => 'test@store.com',
            'is_active' => true,
        ]);

        // Run toggle test as superadmin
        Livewire::actingAs($superadmin)
            ->test(\App\Livewire\SuperAdmin\Stores::class)
            ->call('toggleStoreStatus', $store->id);

        $store->refresh();
        $this->assertFalse((bool)$store->is_active);

        // Toggle back
        Livewire::actingAs($superadmin)
            ->test(\App\Livewire\SuperAdmin\Stores::class)
            ->call('toggleStoreStatus', $store->id);

        $store->refresh();
        $this->assertTrue((bool)$store->is_active);
    }
}
