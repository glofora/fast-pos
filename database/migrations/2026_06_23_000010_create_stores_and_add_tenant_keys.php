<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create stores table
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('owner_name');
            $table->string('phone');
            $table->string('email')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Change role column from enum to string to support 'superadmin' role in SQLite without check constraints
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('cashier')->change();
        });

        // 2. Add store_id to existing tables
        $tables = [
            'users',
            'products',
            'categories',
            'brands',
            'sales',
            'customers',
            'stock_movements',
            'shifts',
            'tax_rates',
            'printer_settings',
            'business_settings'
        ];

        foreach ($tables as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->unsignedBigInteger('store_id')->nullable()->index();
            });
        }

        // 3. Create default store with ID = 1
        $storeId = DB::table('stores')->insertGetId([
            'name' => 'FastPOS Main Store',
            'owner_name' => 'Admin Owner',
            'phone' => '9876543210',
            'email' => 'admin@pos.test',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 4. Update existing records to default store
        foreach ($tables as $t) {
            DB::table($t)->update(['store_id' => $storeId]);
        }

        // 5. Create super admin user (store_id = null)
        DB::table('users')->insert([
            'name' => 'Super Admin',
            'email' => 'superadmin@pos.test',
            'password' => Hash::make(\Illuminate\Support\Str::random(64)),
            'role' => 'superadmin',
            'store_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $tables = [
            'users',
            'products',
            'categories',
            'brands',
            'sales',
            'customers',
            'stock_movements',
            'shifts',
            'tax_rates',
            'printer_settings',
            'business_settings'
        ];

        foreach ($tables as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn('store_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'cashier'])->default('cashier')->change();
        });

        Schema::dropIfExists('stores');

        DB::table('users')->where('email', 'superadmin@pos.test')->delete();
    }
};
