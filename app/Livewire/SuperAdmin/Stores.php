<?php

namespace App\Livewire\SuperAdmin;

use App\Models\BusinessSetting;
use App\Models\PrinterSetting;
use App\Models\Store;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class Stores extends Component
{
    use WithPagination;

    // Register Store Form Fields
    public $storeName = '';

    public $ownerName = '';

    public $phone = '';

    public $email = '';

    public $password = '';

    public $successMessage = '';

    public $shareText = '';

    // Search and Filters
    public $search = '';

    public $statusFilter = 'all';

    // UI state
    public $showModal = false;

    public $showPasswordResetModal = false;

    public $showConfirmResetModal = false;

    public $resetPassword = '';

    public $resetPasswordMessage = '';

    public $resetStoreName = '';

    public $confirmResetStoreId = null;

    public $confirmResetStoreName = '';


    public $showViewStoreModal = false;

    public $viewStore = null;

    public $viewShareMessage = '';

    protected $rules = [
        'storeName' => 'required|string|max:255',
        'ownerName' => 'required|string|max:255',
        'phone' => 'required|string|max:20',
        'email' => 'required|email|max:255|unique:users,email|unique:stores,email',
        'password' => 'required|string|min:8',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingStatusFilter()
    {
        $this->resetPage();
    }

    public function openRegistrationModal()
    {
        $this->resetValidation();
        $this->reset(['storeName', 'ownerName', 'phone', 'email', 'password', 'successMessage', 'shareText']);
        $this->showModal = true;
    }

    public function registerStore()
    {
        $this->validate();

        $storeNameVal = $this->storeName;
        $ownerNameVal = $this->ownerName;
        $phoneVal = $this->phone;
        $emailVal = $this->email;
        $passwordVal = $this->password;
        $createdStoreId = null;

        DB::transaction(function () use ($storeNameVal, $ownerNameVal, $phoneVal, $emailVal, $passwordVal, &$createdStoreId) {
            $store = Store::create([
                'name' => $storeNameVal,
                'owner_name' => $ownerNameVal,
                'phone' => $phoneVal,
                'email' => $emailVal,
                'is_active' => true,
            ]);
            $createdStoreId = $store->id;

            User::create([
                'name' => $ownerNameVal,
                'email' => $emailVal,
                'password' => Hash::make($passwordVal),
                'role' => 'admin',
                'store_id' => $store->id,
            ]);

            BusinessSetting::create([
                'shop_name' => $storeNameVal,
                'email' => $emailVal,
                'phone' => $phoneVal,
                'currency_symbol' => '₹',
                'currency_code' => 'INR',
                'receipt_footer' => 'Thank you for shopping with us!',
                'show_gstin_on_receipt' => true,
                'store_id' => $store->id,
            ]);

            TaxRate::create([
                'name' => 'GST 0%',
                'rate' => 0.00,
                'type' => 'percentage',
                'is_default' => true,
                'is_active' => true,
                'store_id' => $store->id,
            ]);

            PrinterSetting::create([
                'type' => 'thermal_80mm',
                'preview_mode' => true,
                'store_id' => $store->id,
            ]);
        });

        // WhatsApp prefilled message
        $domain = request()->getSchemeAndHttpHost();
        $message = "Hello *{$ownerNameVal}*,\n\n"
             ."Your store *{$storeNameVal}* has been successfully registered on FastPOS! 🎉\n\n"
             ."🔑 *Your Login Credentials*:\n"
             ."• Portal URL: {$domain}/login\n"
             ."• Login Email: {$emailVal}\n"
             .'Keep these credentials safe and start managing your inventory and sales!';

        $this->shareText = $message;
        $this->successMessage = "Store '{$storeNameVal}' registered successfully!";


        // Reset form fields but keep modal open to show Success + Share credentials
        $this->reset(['storeName', 'ownerName', 'phone', 'email', 'password']);
    }

    public function toggleStoreStatus($storeId)
    {
        $store = Store::findOrFail($storeId);
        $store->is_active = ! $store->is_active;
        $store->save();

        session()->flash('status', "Store '{$store->name}' status updated successfully.");
    }

    public function resetStorePassword($storeId)
    {
        $store = Store::findOrFail($storeId);
        $user = User::where('store_id', $store->id)
            ->where('role', 'admin')
            ->firstOrFail();

        $newPassword = Str::random(24);
        $user->password = Hash::make($newPassword);
        $user->save();

        $this->resetPassword = $newPassword;
        $this->resetStoreName = $store->name;
        $this->resetPasswordMessage = $this->buildShareMessage(
            $store->owner_name,
            $store->name,
            $store->email,
            $store->is_active
        );
        $this->showPasswordResetModal = true;
    }

    public function closePasswordResetModal()
    {
        $this->reset(['showPasswordResetModal', 'resetPassword']);
    }

    public function openConfirmResetModal($storeId)
    {
        $store = Store::findOrFail($storeId);
        $this->confirmResetStoreId = $storeId;
        $this->confirmResetStoreName = $store->name;
        $this->showConfirmResetModal = true;
    }

    public function closeConfirmResetModal()
    {
        $this->showConfirmResetModal = false;
        $this->confirmResetStoreId = null;
        $this->confirmResetStoreName = '';
    }

    public function confirmResetPassword()
    {
        $this->showConfirmResetModal = false;
        $storeId = $this->confirmResetStoreId;
        $this->confirmResetStoreId = null;
        $this->confirmResetStoreName = '';
        $this->resetStorePassword($storeId);
    }

    public function openViewStoreModal($storeId)
    {
        $store = Store::with('businessSetting')->findOrFail($storeId);
        $this->viewStore = $store;

        $this->viewShareMessage = $this->buildShareMessage(
            $store->owner_name,
            $store->name,
            $store->email,
            $store->is_active
        );

        $this->showViewStoreModal = true;
    }

    public function closeViewStoreModal()
    {
        $this->showViewStoreModal = false;
        $this->viewStore = null;
    }

    private function buildShareMessage($ownerName, $storeName, $email, $isActive = true)
    {
        $domain = request()->getSchemeAndHttpHost();

        return "Hello {$ownerName},\n\n"
            ."Your store {$storeName} on FastPOS is ".($isActive ? 'active' : 'currently deactivated').".\n\n"
            ."Login details:\n"
            ."Portal URL: {$domain}/login\n"
            ."Login Email: {$email}\n"
            .'You can log in and manage your inventory and sales from the portal.';
    }

    public function render()
    {
        $query = Store::query();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('owner_name', 'like', '%'.$this->search.'%')
                    ->orWhere('email', 'like', '%'.$this->search.'%');
            });
        }

        if ($this->statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($this->statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        $stores = $query->orderBy('id', 'desc')->paginate(10);

        // Calculate total sales for each paginated store using LengthAwarePaginator getCollection()
        $stores->getCollection()->transform(function ($store) {
            $store->total_sales = DB::table('sales')
                ->where('store_id', $store->id)
                ->where('is_refunded', 0)
                ->sum('total_amount');

            return $store;
        });

        return view('livewire.super-admin.stores', [
            'stores' => $stores,
        ])->layout('layouts.admin');
    }
}
