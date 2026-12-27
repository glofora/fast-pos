<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create units table
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name')->unique();
            $table->timestamps();
        });

        // 2. Create unit_conversions table
        Schema::create('unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('from_unit_id')->constrained('units')->onDelete('cascade');
            $table->foreignId('to_unit_id')->constrained('units')->onDelete('cascade');
            $table->string('operator')->default('multiply'); // multiply or divide
            $table->decimal('factor', 16, 4);
            $table->timestamps();
            $table->unique(['product_id', 'from_unit_id', 'to_unit_id']);
        });

        // 3. Add base_unit_id to products and make unit nullable, rename stock_quantity to stock_balance
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('base_unit_id')->nullable()->index();
            $table->string('unit')->nullable()->change();
            $table->renameColumn('stock_quantity', 'stock_balance');
        });

        // 4. Seed default units
        $now = now();
        $units = [
            ['name' => 'Gram', 'short_name' => 'g', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kilogram', 'short_name' => 'kg', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Millilitre', 'short_name' => 'ml', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Litre', 'short_name' => 'ltr', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Piece', 'short_name' => 'pcs', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dozen', 'short_name' => 'dozen', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Bottle', 'short_name' => 'bottle', 'created_at' => $now, 'updated_at' => $now],
        ];
        DB::table('units')->insert($units);

        // Fetch seeded units for mapping
        $unitMap = DB::table('units')->pluck('id', 'short_name')->toArray();

        // Seed global default unit conversions
        $globalConversions = [
            [
                'product_id' => null,
                'from_unit_id' => $unitMap['kg'],
                'to_unit_id' => $unitMap['g'],
                'operator' => 'multiply',
                'factor' => 1000,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_id' => null,
                'from_unit_id' => $unitMap['ltr'],
                'to_unit_id' => $unitMap['ml'],
                'operator' => 'multiply',
                'factor' => 1000,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'product_id' => null,
                'from_unit_id' => $unitMap['dozen'],
                'to_unit_id' => $unitMap['pcs'],
                'operator' => 'multiply',
                'factor' => 12,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];
        DB::table('unit_conversions')->insert($globalConversions);

        // 5. Data migration for existing products and stock movements
        $products = DB::table('products')->get();
        foreach ($products as $product) {
            $oldUnit = strtolower(trim($product->unit));
            $baseUnitShort = 'pcs';
            $multiplier = 1;

            if ($oldUnit === 'kg') {
                $baseUnitShort = 'g';
                $multiplier = 1000;
            } elseif ($oldUnit === 'ltr') {
                $baseUnitShort = 'ml';
                $multiplier = 1000;
            } elseif ($oldUnit === 'dozen') {
                $baseUnitShort = 'pcs';
                $multiplier = 12;
            } elseif ($oldUnit === 'bottle') {
                $baseUnitShort = 'bottle';
                $multiplier = 1;
            } elseif ($oldUnit === 'g' || $oldUnit === 'grams') {
                $baseUnitShort = 'g';
                $multiplier = 1;
            } elseif ($oldUnit === 'ml' || $oldUnit === 'millilitres') {
                $baseUnitShort = 'ml';
                $multiplier = 1;
            }

            $baseUnitId = $unitMap[$baseUnitShort] ?? $unitMap['pcs'];

            // Update product's base_unit_id and convert stock to integer base unit
            $newStock = (int) round($product->stock_balance * $multiplier);
            DB::table('products')->where('id', $product->id)->update([
                'base_unit_id' => $baseUnitId,
                'stock_balance' => $newStock,
                // Also adjust cost_price and selling_price to be in base unit
                'cost_price' => $product->cost_price / $multiplier,
                'selling_price' => $product->selling_price / $multiplier,
            ]);

            // Update historical stock movements for this product
            DB::table('stock_movements')
                ->where('product_id', $product->id)
                ->get()
                ->each(function ($movement) use ($multiplier) {
                    $newQty = (int) round($movement->quantity * $multiplier);
                    DB::table('stock_movements')
                        ->where('id', $movement->id)
                        ->update(['quantity' => $newQty]);
                });
        }

        // 6. Alter stock_balance column in products and quantity column in stock_movements to INTEGER
        Schema::table('products', function (Blueprint $table) {
            $table->integer('stock_balance')->default(0)->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->integer('quantity')->change();
        });
    }

    public function down(): void
    {
        // Revert columns back
        Schema::table('products', function (Blueprint $table) {
            $table->renameColumn('stock_balance', 'stock_quantity');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->decimal('stock_quantity', 12, 2)->change();
            $table->dropColumn('base_unit_id');
            $table->string('unit')->nullable(false)->change();
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('quantity', 12, 2)->change();
        });

        Schema::dropIfExists('unit_conversions');
        Schema::dropIfExists('units');
    }
};
