<?php

namespace App\Http\Controllers;

use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\Customer;
use App\Models\InventoryLedger;
use App\Models\PrinterSetting;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use App\Models\Store;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Models\User;
use App\Services\CheckoutProcessor;
use App\Services\StockManager;
use App\Support\DemoCatalog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class TrainingStoreController extends Controller
{
    public function __invoke(StockManager $stock, CheckoutProcessor $checkout)
    {
        $owner = Auth::user();
        abort_unless($owner?->role === 'superadmin' && !$owner->store_id, 403);

        return DB::transaction(function () use ($owner, $stock, $checkout) {
            abort_if(Store::where('email', Store::TRAINING_EMAIL)->exists(), 409, 'Training store already exists.');
            $store = Store::create([
                'name' => 'FastPOS Training Store',
                'owner_name' => 'Training Admin',
                'email' => Store::TRAINING_EMAIL,
                'phone' => '0000000000',
                'is_active' => true,
            ]);

            $logins = [];
            foreach (['admin', 'cashier'] as $role) {
                $email = "training-{$store->id}-{$role}@fastpos.invalid";
                abort_if(User::where('email', $email)->exists(), 409, 'Training email already in use.');
                $password = Str::random(24);
                $users[$role] = User::create([
                    'store_id' => $store->id,
                    'name' => 'Training '.ucfirst($role),
                    'role' => $role,
                    'email' => $email,
                    'password' => $password,
                ]);
                throw_unless(Auth::validate(compact('email', 'password')), 'Training login check failed.');
                $logins[$role] = compact('email', 'password');
            }

            // Set only the in-memory actor for normal tenant scopes and stock attribution.
            // Never replace the platform administrator's browser session.
            try {
                Auth::setUser($users['admin']);
                BusinessSetting::create([
                    'shop_name' => $store->name, 'email' => $store->email,
                    'currency_symbol' => '₹', 'currency_code' => 'INR',
                    'receipt_footer' => 'TRAINING ONLY — No payment collected',
                    'show_gstin_on_receipt' => false,
                ]);
                PrinterSetting::create(['type' => 'thermal_80mm', 'preview_mode' => true]);
                $tax = TaxRate::create([
                    'name' => 'Training 0%', 'rate' => 0, 'type' => 'percentage',
                    'is_default' => true, 'is_active' => true,
                ]);
                $unit = Unit::where('short_name', 'pcs')->firstOrFail();
                $prefix = 'TRN-'.$store->id.'-';
                foreach (DemoCatalog::PRODUCTS as $i => [$name, $price, $group, $qty, $cost]) {
                    $categories[$group] ??= Category::create(['name' => $group, 'slug' => Str::slug($prefix.$group)]);
                    $product = Product::create([
                        'name' => $name, 'sku' => $prefix.($i + 1), 'barcode' => $prefix.($i + 1),
                        'category_id' => $categories[$group]->id, 'tax_rate_id' => $tax->id,
                        'unit' => 'pcs', 'base_unit_id' => $unit->id, 'stock_balance' => 0,
                        'selling_price' => $price, 'cost_price' => $cost, 'is_active' => true,
                    ]);
                    $stock->addStock($product->id, $qty, $unit->id, 'Training delivery', $prefix.($i + 1));
                    $products[$i] = $product;
                }
                $customers = [null];
                foreach (array_slice(DemoCatalog::CUSTOMERS, 1) as $name) {
                    $customers[] = Customer::create(['name' => $name, 'is_active' => true])->id;
                }

                Auth::setUser($users['cashier']);
                foreach (DemoCatalog::SHIFTS as $orders) {
                    $shift = Shift::create([
                        'user_id' => Auth::id(), 'opened_at' => now(),
                        'opening_balance' => 500, 'status' => 'open',
                    ]);
                    foreach ($orders as $i => [$customer, $index, $qty]) {
                        $product = $products[$index];
                        $checkout->process(
                            [['id' => $product->id, 'name' => $product->name, 'qty' => $qty]],
                            ['cash', 'card', 'upi', 'cash'][$i],
                            cashTendered: $qty * $product->selling_price,
                            customerId: $customers[$customer],
                            userId: Auth::id()
                        );
                    }
                    $shift->closeShift($shift->refresh()->computeExpectedClosing(), 'Training shift');
                }

                throw_unless(
                    Product::count() === 24 && Customer::count() === 12 && Category::count() === 6
                    && InventoryLedger::where('source_type', 'purchase')->count() === 24
                    && Shift::where('status', 'closed')->count() === 6
                    && Sale::count() === 24 && (float) Sale::sum('total_amount') === 3295.0,
                    'Training store verification failed.'
                );
            } finally {
                Auth::setUser($owner);
            }

            return response()->view('training-store', compact('store', 'logins'))
                ->header('Cache-Control', 'private, no-store')
                ->header('Referrer-Policy', 'no-referrer');
        });
    }
}
