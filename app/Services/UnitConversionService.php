<?php

namespace App\Services;

use App\Models\Product;
use App\Models\UnitConversion;
use RuntimeException;

class UnitConversionService
{
    /**
     * Queries the custom product rule first, then falls back to the global rule (product_id IS NULL).
     * Throws a clear exception if no conversion mapping is found.
     */
    public function getConversionRule(?int $productId, int $fromUnitId, int $toUnitId): UnitConversion
    {
        // 1. Check custom product conversion rule
        if ($productId !== null) {
            $rule = UnitConversion::where('product_id', $productId)
                ->where('from_unit_id', $fromUnitId)
                ->where('to_unit_id', $toUnitId)
                ->first();

            if ($rule) {
                return $rule;
            }
        }

        // 2. Fall back to global system-wide conversion rule
        $rule = UnitConversion::whereNull('product_id')
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->first();

        if ($rule) {
            return $rule;
        }

        throw new RuntimeException("No conversion rule found from unit ID {$fromUnitId} to unit ID {$toUnitId} for product ID " . ($productId ?? 'NULL'));
    }

    /**
     * Converts a given quantity in a specific unit to the product's base unit (float).
     */
    public function convertToBaseUnit(int $productId, float $quantity, int $currentUnitId): float
    {
        $product = Product::findOrFail($productId);
        $baseUnitId = $product->base_unit_id;

        if ($currentUnitId === $baseUnitId) {
            return round($quantity, 4);
        }

        try {
            // Check direct path: from current unit to base unit
            $rule = $this->getConversionRule($productId, $currentUnitId, $baseUnitId);
            
            if ($rule->operator === 'multiply') {
                return round($quantity * $rule->factor, 4);
            } else {
                return round($quantity / $rule->factor, 4);
            }
        } catch (RuntimeException $e) {
            // Check inverse path: from base unit to current unit
            try {
                $rule = $this->getConversionRule($productId, $baseUnitId, $currentUnitId);
                
                // If rule goes from base unit to current unit, convert to base by using inverse operator
                if ($rule->operator === 'multiply') {
                    return round($quantity / $rule->factor, 4);
                } else {
                    return round($quantity * $rule->factor, 4);
                }
            } catch (RuntimeException $e2) {
                throw new RuntimeException("No conversion path found between unit ID {$currentUnitId} and base unit ID {$baseUnitId} for product {$product->name} (ID {$productId}).");
            }
        }
    }

    /**
     * Converts a base unit quantity back to target unit (float).
     */
    public function convertFromBaseUnit(int $productId, float $baseQuantity, int $targetUnitId): float
    {
        $product = Product::findOrFail($productId);
        $baseUnitId = $product->base_unit_id;

        if ($targetUnitId === $baseUnitId) {
            return round($baseQuantity, 4);
        }

        try {
            // Check direct path: from target unit to base unit
            $rule = $this->getConversionRule($productId, $targetUnitId, $baseUnitId);
            
            // To convert FROM base unit to target unit using a rule defined from target to base:
            // apply inverse operator
            if ($rule->operator === 'multiply') {
                return round($baseQuantity / $rule->factor, 4);
            } else {
                return round($baseQuantity * $rule->factor, 4);
            }
        } catch (RuntimeException $e) {
            // Check inverse path: from base unit to target unit
            try {
                $rule = $this->getConversionRule($productId, $baseUnitId, $targetUnitId);
                
                // If rule goes from base to target, convert from base by using direct operator
                if ($rule->operator === 'multiply') {
                    return round($baseQuantity * $rule->factor, 4);
                } else {
                    return round($baseQuantity / $rule->factor, 4);
                }
            } catch (RuntimeException $e2) {
                throw new RuntimeException("No conversion path found between base unit ID {$baseUnitId} and target unit ID {$targetUnitId} for product {$product->name} (ID {$productId}).");
            }
        }
    }
}
