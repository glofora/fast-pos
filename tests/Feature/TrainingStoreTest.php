<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Store;
use App\Models\User;
use App\Livewire\ShiftManagement;
use App\Livewire\PosTerminal;
use Livewire\Livewire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_conflicting_account_rolls_back_the_entire_store(): void
    {
        $owner = User::where('role', 'superadmin')->firstOrFail();
        User::factory()->create(['email' => 'training-2-cashier@fastpos.invalid', 'store_id' => 1]);
        $this->actingAs($owner)->post('/superadmin/training-store')->assertStatus(409);
        $this->assertDatabaseMissing('stores', ['email' => Store::TRAINING_EMAIL]);
        $this->assertDatabaseMissing('users', ['email' => 'training-2-admin@fastpos.invalid']);
        $this->assertAuthenticatedAs($owner);
    }

    public function test_training_store_provisioning_and_role_isolation(): void
    {
        $this->withoutExceptionHandling();
        $owner = User::where('role', 'superadmin')->firstOrFail();
        $this->actingAs($owner);
        $result = $this->post('/superadmin/training-store')->assertOk();
        $this->assertAuthenticatedAs($owner);
        $store = $result->viewData('store');
        $this->assertSame(24, $store->sales()->count());
        $this->assertSame(0, Sale::where('store_id', '!=', $store->id)->count());
        $this->get('/superadmin')->assertOk()->assertSee('Training store #'.$store->id);
        $this->withExceptionHandling();
        $this->post('/superadmin/training-store')->assertStatus(409);
        foreach ($result->viewData('logins') as $role => $credentials) {
            auth()->logout();
            $this->withSession(['login_captcha' => 7])->post('/login', $credentials + ['captcha' => 7])->assertRedirect();
            $this->assertSame($role, auth()->user()->role);
            $this->assertSame($store->id, auth()->user()->store_id);
            $this->get('/superadmin')->assertForbidden();
            $this->get('/shift')->assertOk();
            $this->assertSame(24, SaleItem::count());
            $this->assertSame(18.0, (float) Product::where('name', 'Apples')->firstOrFail()->stock_balance);
            if ($role === 'admin') {
                $this->get('/pos')->assertOk();
                foreach (['/admin', '/admin/inventory', '/admin/sales', '/admin/sales/top-products', '/admin/sales/profit-loss', '/admin/purchases'] as $url) {
                    $this->get($url)->assertOk();
                }
            } else {
                $this->get('/admin')->assertForbidden();
                $this->get('/pos')->assertRedirect('/shift');
                Livewire::test(ShiftManagement::class)->set('openingBalance', 500)->call('openShift')->assertRedirect('/pos');
                $this->get('/pos')->assertOk();
                $product = Product::where('name', 'Apples')->firstOrFail();
                Livewire::test(PosTerminal::class)
                    ->call('checkout', [['id' => $product->id, 'name' => 'Apples', 'qty' => 2]], 'cash', 0, 200, 0, 0, null)
                    ->assertDispatched('checkout-complete');
                $this->assertSame(16.0, (float) $product->refresh()->stock_balance);
                Livewire::test(ShiftManagement::class)->set('actualClosingBalance', 660)->call('closeShift');
                $this->assertNull(auth()->user()->activeShift());
            }
        }
        auth()->logout();
        $other = User::factory()->create(['store_id' => 1, 'role' => 'admin']);
        $this->actingAs($other);
        $this->assertSame(0, SaleItem::count());
        $this->get('/admin')->assertOk()->assertDontSee('Apples');
        $this->post('/superadmin/training-store')->assertForbidden();
        $this->assertSame(2, Store::count());
    }
}
