<?php

namespace App\Livewire\Admin;

use App\Models\PrinterSetting;
use Livewire\Component;

class PrinterSettings extends Component
{
    public string $type        = 'standard';
    public bool   $previewMode = true;

    public function mount(): void
    {
        $setting = PrinterSetting::where('user_id', auth()->id())
            ->orWhereNull('user_id')
            ->first();

        if ($setting) {
            $this->type        = $setting->type;
            $this->previewMode = $setting->preview_mode;
        }
    }

    protected $rules = [
        'type'        => 'required|in:standard,thermal_80mm,thermal_58mm',
        'previewMode' => 'boolean',
    ];

    public function save(): void
    {
        $this->validate();

        PrinterSetting::updateOrCreate(
            ['user_id' => auth()->id()],
            ['type' => $this->type, 'preview_mode' => $this->previewMode]
        );

        session()->flash('success', 'Printer settings saved.');
    }

    public function render()
    {
        return view('livewire.admin.printer-settings')
            ->layout('layouts.admin');
    }
}
