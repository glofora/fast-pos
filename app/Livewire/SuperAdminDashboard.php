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

class SuperAdminDashboard extends Component
{
    public function render()
    {
        // Query only the 10 latest stores for the dashboard preview
        $stores = Store::orderBy('id', 'desc')->limit(10)->get()->map(function ($store) {
            $store->total_sales = DB::table('sales')
                ->where('store_id', $store->id)
                ->where('is_refunded', 0)
                ->sum('total_amount');
            return $store;
        });

        // Calculations calculated across all stores
        $totalStores = Store::count();
        $activeStores = Store::where('is_active', true)->count();
        $trainingStore = Store::where('email', Store::TRAINING_EMAIL)->first();
        $totalPlatformSales = DB::table('sales')->where('is_refunded', 0)
            ->when($trainingStore, fn ($query) => $query->where('store_id', '!=', $trainingStore->id))
            ->sum('total_amount');

        return view('livewire.super-admin-dashboard', [
            'stores'             => $stores,
            'totalStores'        => $totalStores,
            'activeStores'       => $activeStores,
            'totalPlatformSales' => $totalPlatformSales,
            'trainingStore' => $trainingStore,
        ])->layout('layouts.admin');
    }
}
