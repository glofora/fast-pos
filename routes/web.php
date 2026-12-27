<?php

use App\Livewire\Admin\BusinessSettings;
use App\Livewire\Admin\CanceledItemsReport;
use App\Livewire\Admin\CustomerManagement;
use App\Livewire\Admin\InventoryManagement;
use App\Livewire\Admin\PrinterSettings;
use App\Livewire\Admin\PurchaseManagement;
use App\Livewire\Admin\ReportingDashboard;
use App\Livewire\Admin\ProfitLossReport;
use App\Livewire\Admin\SalesReport;
use App\Livewire\Admin\ShiftAuditLog;
use App\Livewire\Admin\TopProductsReport;
use App\Livewire\Admin\TransactionsReport;
use App\Livewire\Admin\UserManagement;
use App\Livewire\PosTerminal;
use App\Livewire\ShiftManagement;
use App\Livewire\RegisterStore;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\DemoController;

// ─── Guest Routes (Breeze auth) ───
require __DIR__.'/auth.php';

Route::get('/demo', [DemoController::class, 'show'])->middleware('guest');
Route::post('/demo', [DemoController::class, 'update'])->middleware(['guest', 'throttle:6,1']);
Route::post('/demo/switch', [DemoController::class, 'switchRole'])->middleware('auth');

Route::get('/', [AuthenticatedSessionController::class, 'home'])->name('dashboard');

Route::get('/register-store', RegisterStore::class)->middleware('guest')->name('register-store');

// ─── Authenticated Routes ───
Route::middleware('auth')->group(function () {

    // Shift Management (accessible to all authenticated users)
    Route::get('/shift', ShiftManagement::class)->name('shift.index');

    // POS Terminal (requires an open shift for cashiers)
    Route::get('/pos', PosTerminal::class)->middleware('shift.open')->name('pos');

    // ─── Super Admin-Only Routes ───
    Route::middleware('superadmin')->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::post('/training-store', \App\Http\Controllers\TrainingStoreController::class)
            ->middleware('throttle:3,1')->name('training');
        Route::get('/', \App\Livewire\SuperAdminDashboard::class)->name('dashboard');
        Route::get('/stores', \App\Livewire\SuperAdmin\Stores::class)->name('stores');
    });

    // ─── Admin-Only Routes ───
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/',          ReportingDashboard::class)->name('dashboard');
        Route::get('/shifts',     ShiftAuditLog::class)->name('shifts');
        Route::get('/users',     UserManagement::class)->name('users');
        Route::get('/customers', CustomerManagement::class)->name('customers');
        Route::get('/inventory', InventoryManagement::class)->name('inventory');
        Route::post('/inventory/import-csv', [App\Http\Controllers\Admin\CsvImportController::class, 'import'])->name('inventory.import-csv');
        Route::get('/purchases', PurchaseManagement::class)->name('purchases');
        Route::get('/sales',                  SalesReport::class)->name('sales');
        Route::get('/sales/top-products',     TopProductsReport::class)->name('sales.top-products');
        Route::get('/sales/transactions',     TransactionsReport::class)->name('sales.transactions');
        Route::get('/sales/canceled-items',   CanceledItemsReport::class)->name('sales.canceled-items');
        Route::get('/sales/profit-loss',      ProfitLossReport::class)->name('sales.profit-loss');
        Route::get('/printer',   PrinterSettings::class)->name('printer');
        Route::get('/settings',  BusinessSettings::class)->name('settings');
    });


    // Profile routes
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [App\Http\Controllers\ProfileController::class, 'destroy'])->name('profile.destroy');

});

// Guest-accessible digital receipt preview route
Route::get('/receipt/{receipt_number}', [App\Http\Controllers\ReceiptController::class, 'showPublicReceipt'])->middleware(['signed', 'throttle:60,1'])->name('receipts.public.show');
