<?php

namespace App\Livewire;

use App\Models\BusinessSetting;
use App\Models\PrinterSetting;
use App\Models\Store;
use App\Models\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class RegisterStore extends Component
{
    public $storeName = '';
    public $ownerName = '';
    public $phone = '';
    public $whatsappNumber = '';
    public $email = '';
    public $password = '';

    // Security fields
    public $honeypot = '';
    public $captchaQuestion = '';
    public $userCaptchaInput = '';

    public $successMessage = '';
    public $whatsappLink = '';
    public $shareText = '';
    public $registrationDetails = [];
    public $showDetailsModal = false;

    protected $rules = [
        'storeName'      => 'required|string|max:255',
        'ownerName'      => 'required|string|max:255',
        'phone'          => 'required|string|max:20',
        'whatsappNumber' => 'required|string|max:20',
        'email'          => 'required|email|max:255|unique:users,email|unique:stores,email',
        'password'       => 'required|string|min:8',
    ];

    public function mount()
    {
        $this->generateCaptcha();
    }

    public function generateCaptcha()
    {
        $num1 = rand(2, 9);
        $num2 = rand(2, 9);
        $this->captchaQuestion = "What is {$num1} + {$num2}?";
        session(['store_captcha' => $num1 + $num2]);
    }

    public function register()
    {
        if (!\Illuminate\Support\Facades\RateLimiter::attempt('store:'.request()->ip(), 5, fn () => true, 60)) {
            $this->addError('storeName', 'Please wait a minute and try again.');
            return;
        }
        if (!empty($this->honeypot)) {
            $this->addError('storeName', 'Spam detection triggered.');
            return;
        }

        // 2. Captcha validation
        $expected = session()->pull('store_captcha');
        if ($expected === null || (int)$this->userCaptchaInput !== (int)$expected) {
            $this->addError('userCaptchaInput', 'Incorrect captcha answer. Please try again.');
            $this->generateCaptcha();
            $this->userCaptchaInput = '';
            return;
        }

        $this->validate();

        $storeNameVal = $this->storeName;
        $ownerNameVal = $this->ownerName;
        $phoneVal = $this->phone;
        $whatsappNumberVal = $this->whatsappNumber;
        $emailVal = $this->email;
        $passwordVal = $this->password;

        DB::transaction(function () use ($storeNameVal, $ownerNameVal, $phoneVal, $whatsappNumberVal, $emailVal, $passwordVal) {
            // 1. Create Store (disabled by default)
            $store = Store::create([
                'name'             => $storeNameVal,
                'owner_name'       => $ownerNameVal,
                'phone'            => $phoneVal,
                'whatsapp_number'  => $whatsappNumberVal,
                'email'            => $emailVal,
                'is_active'        => false,
            ]);

            // 2. Create Owner User
            User::create([
                'name'     => $ownerNameVal,
                'email'    => $emailVal,
                'password' => Hash::make($passwordVal),
                'role'     => 'admin',
                'store_id' => $store->id,
            ]);

            // 3. Create Default Business Settings
            BusinessSetting::create([
                'shop_name'             => $storeNameVal,
                'email'                 => $emailVal,
                'phone'                 => $phoneVal,
                'currency_symbol'       => '₹',
                'currency_code'         => 'INR',
                'receipt_footer'        => 'Thank you for shopping with us!',
                'show_gstin_on_receipt' => true,
                'store_id'              => $store->id,
            ]);

            // 4. Create Default Tax Rate (GST 0%)
            TaxRate::create([
                'name'       => 'GST 0%',
                'rate'       => 0.00,
                'type'       => 'percentage',
                'is_default' => true,
                'is_active'  => true,
                'store_id'   => $store->id,
            ]);

            // 5. Create Default Printer Setting
            PrinterSetting::create([
                'type'         => 'thermal_80mm',
                'preview_mode' => true,
                'store_id'     => $store->id,
            ]);
        });

        // 6. Generate WhatsApp Sharing Link
        $domain = request()->getSchemeAndHttpHost();
        $message = "Hello *{$ownerNameVal}*,\n\n"
                 . "Your store *{$storeNameVal}* has been successfully registered on FastPOS! 🎉\n\n"
                 . "🔑 *Your Login Credentials*:\n"
                 . "• Portal URL: {$domain}/login\n"
                 . "• Login Email: {$emailVal}\n"
                 . "Please wait, we will contact you soon for activation!";

        $this->registrationDetails = [
            'store_name' => $storeNameVal,
            'owner_name' => $ownerNameVal,
            'phone' => $phoneVal,
            'whatsapp_number' => $whatsappNumberVal,
            'portal_url' => "{$domain}/login",
            'login_email' => $emailVal,
        ];
        $this->shareText = $message;
        $this->whatsappLink = 'https://api.whatsapp.com/send?text=' . rawurlencode($message);

        $this->successMessage = "Store '{$storeNameVal}' is registered";
        
        // Reset form fields
        $this->storeName = '';
        $this->ownerName = '';
        $this->phone = '';
        $this->whatsappNumber = '';
        $this->email = '';
        $this->password = '';
        $this->userCaptchaInput = '';
        $this->generateCaptcha();
    }

    public function openDetailsModal()
    {
        $this->showDetailsModal = true;
    }

    public function closeDetailsModal()
    {
        $this->showDetailsModal = false;
    }

    public function render()
    {
        return view('livewire.register-store')
            ->layout('layouts.blank');
    }
}
