<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\InventoryLedger;
use App\Models\UnitConversion;
use App\Services\StockManager;
use App\Services\UnitConversionService;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

class PurchaseManagement extends Component
{
    use WithPagination;

    // Create Purchase Form Fields
    public int    $productId    = 0;
    public int    $unitId       = 0;
    public float  $quantity     = 0;
    public float  $newCostPrice  = 0;
    public string $note         = '';

    // Search and Filters
    public string $search = '';
    public int    $filterProduct = 0;

    // UI state
    public bool   $showModal = false;

    protected $rules = [
        'productId'    => 'required|exists:products,id',
        'unitId'       => 'required|exists:units,id',
        'quantity'     => 'required|numeric|min:0.01',
        'newCostPrice' => 'required|numeric|min:0',
        'note'         => 'nullable|string|max:255',
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterProduct()
    {
        $this->resetPage();
    }

    #[Computed]
    public function allowedUnits()
    {
        if (!$this->productId) {
            return [];
        }

        $product = Product::with(['baseUnit', 'unitConversions.fromUnit', 'unitConversions.toUnit'])->find($this->productId);
        if (!$product) {
            return [];
        }

        $units = [];
        $seenUnitIds = [];

        if ($product->baseUnit) {
            $units[] = $product->baseUnit;
            $seenUnitIds[$product->baseUnit->id] = true;
        }

        foreach ($product->unitConversions as $conversion) {
            $altUnit = $conversion->from_unit_id === $product->base_unit_id
                ? $conversion->toUnit
                : $conversion->fromUnit;

            if ($altUnit && !isset($seenUnitIds[$altUnit->id])) {
                $units[] = $altUnit;
                $seenUnitIds[$altUnit->id] = true;
            }
        }

        if ($product->base_unit_id) {
            $globalConversions = UnitConversion::whereNull('product_id')
                ->where(function ($q) use ($product) {
                    $q->where('from_unit_id', $product->base_unit_id)
                      ->orWhere('to_unit_id', $product->base_unit_id);
                })
                ->with(['fromUnit', 'toUnit'])
                ->get();

            foreach ($globalConversions as $gc) {
                $altUnit = $gc->from_unit_id === $product->base_unit_id
                    ? $gc->toUnit
                    : $gc->fromUnit;

                if ($altUnit && !isset($seenUnitIds[$altUnit->id])) {
                    $units[] = $altUnit;
                    $seenUnitIds[$altUnit->id] = true;
                }
            }
        }

        return $units;
    }

    public function updatedProductId($value): void
    {
        $product = Product::find($value);
        if ($product) {
            $this->unitId = $product->base_unit_id ?: 0;
            $this->updateDefaultCostPrice();
        } else {
            $this->unitId = 0;
            $this->newCostPrice = 0;
        }
    }

    public function updatedUnitId($value): void
    {
        $this->updateDefaultCostPrice();
    }

    private function updateDefaultCostPrice(): void
    {
        $product = Product::find($this->productId);
        if (!$product || !$this->unitId) {
            return;
        }

        $baseCostPrice = (float) $product->cost_price;
        if ((int) $product->base_unit_id === (int) $this->unitId) {
            $this->newCostPrice = $baseCostPrice;
            return;
        }

        try {
            $baseUnitsPerSelectedUnit = app(UnitConversionService::class)
                ->convertToBaseUnit($product->id, 1.0, (int) $this->unitId);
            $this->newCostPrice = round($baseCostPrice * $baseUnitsPerSelectedUnit, 4);
        } catch (\RuntimeException $e) {
            $this->newCostPrice = $baseCostPrice;
        }
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->reset(['productId', 'unitId', 'quantity', 'newCostPrice', 'note']);
        $this->showModal = true;
    }

    public function addPurchase(): void
    {
        $this->validate();

        $product = Product::findOrFail($this->productId);

        // Convert entered cost price back to base unit cost price before updating
        $baseCostPrice = (float) $this->newCostPrice;
        if ((int) $this->unitId !== (int) $product->base_unit_id) {
            try {
                $baseUnitsPerSelectedUnit = app(UnitConversionService::class)
                    ->convertToBaseUnit($product->id, 1.0, (int) $this->unitId);
                $baseCostPrice = $baseUnitsPerSelectedUnit != 0.0
                    ? round($this->newCostPrice / $baseUnitsPerSelectedUnit, 4)
                    : 0.0;
            } catch (\RuntimeException $e) {
                $baseCostPrice = (float) $this->newCostPrice;
            }
        }

        if ($baseCostPrice && $baseCostPrice != $product->cost_price) {
            $product->update(['cost_price' => $baseCostPrice]);
        }

        // Increment stock
        $stockManager = app(StockManager::class);
        $stockManager->addStock(
            $this->productId,
            $this->quantity,
            $this->unitId,
            $this->note ?: "Stock purchased"
        );

        $this->reset(['productId', 'unitId', 'quantity', 'newCostPrice', 'note']);
        $this->showModal = false;
        
        session()->flash('success', "Stock updated for {$product->name}.");
    }

    public function render()
    {
        $products = Product::with(['baseUnit'])->orderBy('name')->get();

        $query = InventoryLedger::with(['product.baseUnit', 'user'])
            ->where('source_type', 'purchase');

        if ($this->search) {
            $query->whereHas('product', function ($q) {
                $q->where('name', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->filterProduct > 0) {
            $query->where('product_id', $this->filterProduct);
        }

        $movements = $query->latest()->paginate(15);

        return view('livewire.admin.purchase-management', compact('products', 'movements'))
            ->layout('layouts.admin');
    }
}
