<?php

namespace App\Services;

use App\Models\Product;
use App\Models\InventoryLedger;
use App\Models\StockBatch;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockManager
{
    protected UnitConversionService $conversionService;

    public function __construct(UnitConversionService $conversionService)
    {
        $this->conversionService = $conversionService;
    }

    /**
     * Convert incoming quantity from purchase unit to base unit and increment stock.
     */
    public function addStock(
        int $productId,
        float $quantity,
        ?int $unitId = null,
        string $note = 'Stock purchased',
        ?string $batchNumber = null,
        ?string $expiryDate = null,
        ?float $costPrice = null,
        ?string $sourceType = 'purchase',
        ?int $sourceId = null
    ): void {
        DB::transaction(function () use ($productId, $quantity, $unitId, $note, $batchNumber, $expiryDate, $costPrice, $sourceType, $sourceId) {
            $product = Product::findOrFail($productId);
            $resolvedUnitId = $unitId ?: $product->base_unit_id;
            if (!$resolvedUnitId) {
                $resolvedUnitId = \App\Models\Unit::value('id');
            }
            $baseQuantity = $this->convertToBase($product, $quantity, $resolvedUnitId);

            // Increment product stock
            $product->increment('stock_balance', $baseQuantity);
            $product->refresh(); // get updated stock_balance

            // Create batch
            $generatedBatchNumber = $batchNumber ?: ('BAT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4)));
            $batch = StockBatch::create([
                'product_id' => $productId,
                'batch_number' => $generatedBatchNumber,
                'expiry_date' => $expiryDate,
                'quantity' => $baseQuantity,
                'initial_quantity' => $baseQuantity,
                'cost_price' => $costPrice !== null ? $costPrice : $product->cost_price,
                'store_id' => $product->store_id,
            ]);

            // Create inventory ledger record
            InventoryLedger::create([
                'product_id' => $productId,
                'batch_id' => $batch->id,
                'user_id' => auth()->id() ?: 1,
                'store_id' => $product->store_id,
                'source_type' => $sourceType ?: 'purchase',
                'source_id' => $sourceId,
                'quantity_delta' => $baseQuantity,
                'balance_after' => $product->stock_balance,
                'note' => $note . " (Batch: {$generatedBatchNumber})",
            ]);
        });
    }

    /**
     * Convert selling quantity to base unit and decrement stock using FEFO order.
     */
    public function deductStock(
        int $productId,
        float $quantity,
        ?int $unitId = null,
        string $note = 'Sale',
        ?string $sourceType = 'sale',
        ?int $sourceId = null
    ): void {
        DB::transaction(function () use ($productId, $quantity, $unitId, $note, $sourceType, $sourceId) {
            $product = Product::findOrFail($productId);
            $resolvedUnitId = $unitId ?: $product->base_unit_id;
            if (!$resolvedUnitId) {
                $resolvedUnitId = \App\Models\Unit::value('id');
            }
            $baseQuantity = $this->convertToBase($product, $quantity, $resolvedUnitId);

            // Fetch batches using FEFO: expiry_date ASC (with nulls last), then ID ASC
            $batches = StockBatch::where('product_id', $productId)
                ->where('quantity', '>', 0)
                ->orderByRaw('expiry_date IS NULL, expiry_date ASC, id ASC')
                ->lockForUpdate()
                ->get();

            $remainingToDeduct = $baseQuantity;
            $product->decrement('stock_balance', $baseQuantity);
            $product->refresh();

            $userId = auth()->id() ?: 1;
            $storeId = $product->store_id;

            foreach ($batches as $batch) {
                if ($remainingToDeduct <= 0) break;

                $deduction = min($batch->quantity, $remainingToDeduct);
                $batch->decrement('quantity', $deduction);
                $remainingToDeduct -= $deduction;

                InventoryLedger::create([
                    'product_id' => $productId,
                    'batch_id' => $batch->id,
                    'user_id' => $userId,
                    'store_id' => $storeId,
                    'source_type' => $sourceType ?: 'sale',
                    'source_id' => $sourceId,
                    'quantity_delta' => -$deduction,
                    'balance_after' => $product->stock_balance + $remainingToDeduct, // running total
                    'note' => $note . " (Batch: {$batch->batch_number})",
                ]);
            }

            // If remaining to deduct is still greater than 0, write ledger for the leftover without a batch
            if ($remainingToDeduct > 0) {
                InventoryLedger::create([
                    'product_id' => $productId,
                    'batch_id' => null,
                    'user_id' => $userId,
                    'store_id' => $storeId,
                    'source_type' => $sourceType ?: 'sale',
                    'source_id' => $sourceId,
                    'quantity_delta' => -$remainingToDeduct,
                    'balance_after' => $product->stock_balance,
                    'note' => $note . " (Excess Stock Deducted)",
                ]);
            }
        });
    }

    /**
     * Helper to convert base unit integer stock back into a readable decimal/float.
     */
    public function getFormattedStock(int $productId, ?int $displayUnitId = null): float
    {
        $product = Product::findOrFail($productId);
        $resolvedUnitId = $displayUnitId ?: $product->base_unit_id;
        if (!$resolvedUnitId) {
            $resolvedUnitId = \App\Models\Unit::value('id');
        }
        return $this->convertFromBase($product, $product->stock_balance, $resolvedUnitId);
    }

    /**
     * Convert a quantity from a given unit to the product's base unit (float).
     */
    public function convertToBase(Product $product, float $quantity, ?int $unitId = null): float
    {
        $resolvedUnitId = $unitId ?: $product->base_unit_id;
        if (!$resolvedUnitId) {
            $resolvedUnitId = \App\Models\Unit::value('id');
        }

        return $this->conversionService->convertToBaseUnit($product->id, $quantity, $resolvedUnitId);
    }

    /**
     * Convert a quantity from the product's base unit (float) to a target unit.
     */
    public function convertFromBase(Product $product, float $baseQuantity, ?int $unitId = null): float
    {
        $resolvedUnitId = $unitId ?: $product->base_unit_id;
        if (!$resolvedUnitId) {
            $resolvedUnitId = \App\Models\Unit::value('id');
        }

        return $this->conversionService->convertFromBaseUnit($product->id, $baseQuantity, $resolvedUnitId);
    }

    /**
     * Calculate unit price for a specific unit based on conversion configurations.
     */
    public function getUnitPrice(Product $product, ?int $unitId = null): float
    {
        $resolvedUnitId = $unitId ?: $product->base_unit_id;
        if (!$resolvedUnitId) {
            $resolvedUnitId = \App\Models\Unit::value('id');
        }

        $basePrice = (float) $product->selling_price;
        if ($product->base_unit_id === $resolvedUnitId) {
            return $basePrice;
        }

        // Determine how many base units 1 unit of $resolvedUnitId represents
        $baseUnitsInOneTargetUnit = $this->conversionService->convertToBaseUnit($product->id, 1.0, $resolvedUnitId);

        return $basePrice * $baseUnitsInOneTargetUnit;
    }
}
