<?php

namespace App\Livewire\Admin;

use App\Models\BusinessSetting;
use App\Models\TaxRate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class BusinessSettings extends Component
{
    use WithFileUploads;

    // Business profile
    public string  $shopName      = '';
    public string  $address       = '';
    public string  $city          = '';
    public string  $state         = '';
    public string  $phone         = '';
    public string  $email         = '';
    public string  $gstin         = '';
    public string  $currencySymbol = '₹';
    public string  $currencyCode  = 'INR';
    public string  $receiptFooter = '';
    public bool    $showGstinOnReceipt = true;
    public bool    $enableLoyalty = false;
    public float   $loyaltyEarnRate = 1.00;
    public float   $loyaltyRedeemRate = 1.00;
    public float   $loyaltyMinRedemptionPoints = 0.00;

    // Tax Rates
    public string  $taxName       = '';
    public float   $taxRate       = 0;
    public bool    $taxIsDefault  = false;
    public ?int    $editingTaxId  = null;
    public bool    $showTaxModal  = false;

    public function mount(): void
    {
        $s = BusinessSetting::instance();
        $this->shopName           = $s->shop_name;
        $this->address            = $s->address ?? '';
        $this->city               = $s->city ?? '';
        $this->state              = $s->state ?? '';
        $this->phone              = $s->phone ?? '';
        $this->email              = $s->email ?? '';
        $this->gstin              = $s->gstin ?? '';
        $this->currencySymbol     = $s->currency_symbol;
        $this->currencyCode       = $s->currency_code;
        $this->receiptFooter      = $s->receipt_footer;
        $this->showGstinOnReceipt = $s->show_gstin_on_receipt;
        $this->enableLoyalty      = $s->enable_loyalty ?? false;
        $this->loyaltyEarnRate    = (float)($s->loyalty_earn_rate ?? 1.00);
        $this->loyaltyRedeemRate  = (float)($s->loyalty_redeem_rate ?? 1.00);
        $this->loyaltyMinRedemptionPoints = (float)($s->loyalty_min_redemption_points ?? 0.00);
    }

    protected $rules = [
        'shopName'      => 'required|string|max:255',
        'gstin'         => 'nullable|string|max:20',
        'phone'         => 'nullable|string|max:20',
        'email'         => 'nullable|email',
        'address'       => 'nullable|string|max:500',
        'receiptFooter' => 'nullable|string|max:255',
        'enableLoyalty' => 'boolean',
        'loyaltyEarnRate' => 'required|numeric|min:0',
        'loyaltyRedeemRate' => 'required|numeric|min:0',
        'loyaltyMinRedemptionPoints' => 'required|numeric|min:0',
    ];

    public function saveBusiness(): void
    {
        $this->validate();
        BusinessSetting::instance()->update([
            'shop_name'              => $this->shopName,
            'address'                => $this->address,
            'city'                   => $this->city,
            'state'                  => $this->state,
            'phone'                  => $this->phone,
            'email'                  => $this->email,
            'gstin'                  => strtoupper($this->gstin),
            'currency_symbol'        => $this->currencySymbol,
            'currency_code'          => $this->currencyCode,
            'receipt_footer'         => $this->receiptFooter,
            'show_gstin_on_receipt'  => $this->showGstinOnReceipt,
            'enable_loyalty'         => $this->enableLoyalty,
            'loyalty_earn_rate'      => $this->loyaltyEarnRate,
            'loyalty_redeem_rate'    => $this->loyaltyRedeemRate,
            'loyalty_min_redemption_points' => $this->loyaltyMinRedemptionPoints,
        ]);
        session()->flash('success', 'Business settings saved.');
    }

    public function saveTaxRate(): void
    {
        $this->validate([
            'taxName' => 'required|string|max:100',
            'taxRate' => 'required|numeric|min:0|max:100',
        ]);

        if ($this->taxIsDefault) {
            // Clear other defaults
            TaxRate::where('is_default', true)->update(['is_default' => false]);
        }

        if ($this->editingTaxId) {
            TaxRate::findOrFail($this->editingTaxId)->update([
                'name' => $this->taxName, 'rate' => $this->taxRate, 'is_default' => $this->taxIsDefault,
            ]);
        } else {
            TaxRate::create(['name' => $this->taxName, 'rate' => $this->taxRate, 'is_default' => $this->taxIsDefault]);
        }

        $this->reset(['taxName', 'taxRate', 'taxIsDefault', 'editingTaxId']);
        $this->showTaxModal = false;
        session()->flash('success', 'Tax rate saved.');
    }

    public function editTax(int $id): void
    {
        $t = TaxRate::findOrFail($id);
        $this->editingTaxId = $id;
        $this->taxName      = $t->name;
        $this->taxRate      = (float)$t->rate;
        $this->taxIsDefault = $t->is_default;
        $this->showTaxModal = true;
    }

    public function deleteTax(int $id): void
    {
        TaxRate::findOrFail($id)->delete();
        session()->flash('success', 'Tax rate deleted.');
    }

    public function toggleTaxActive(int $id): void
    {
        $t = TaxRate::findOrFail($id);
        $t->update(['is_active' => !$t->is_active]);
    }

    public function render()
    {
        $taxRates = TaxRate::orderBy('rate')->get();
        return view('livewire.admin.business-settings', compact('taxRates'))
            ->layout('layouts.admin');
    }
}
