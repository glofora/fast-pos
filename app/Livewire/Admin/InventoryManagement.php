<?php

namespace App\Livewire\Admin;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\InventoryLedger;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Models\UnitConversion;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class InventoryManagement extends Component
{
    use WithPagination, WithFileUploads;

    // Product fields
    public string  $name          = '';
    public string  $sku           = '';
    public string  $barcode       = '';
    public int     $categoryId    = 0;
    public ?int    $brandId       = null;
    public ?int    $taxRateId     = null;
    public string  $hsnCode       = '';
    public float   $costPrice     = 0;
    public float   $sellingPrice  = 0;
    public         $stockBalance  = 0;
    public ?int    $baseUnitId    = null;
    public string  $unit          = 'pcs';
    public bool    $isActive      = true;
    public ?int    $editingId     = null;
    public bool    $showModal     = false;
    public $csvFile;

    // Conversions UI fields
    public array   $selectedConversions = [];
    public int     $newConversionUnitId = 0;
    public string  $newConversionOperator = 'multiply';
    public float   $newConversionFactor = 1;

    // Tab state: products | categories | brands
    public string  $tab           = 'products';

    // Search
    public string  $search        = '';
    public int     $filterCatId   = 0;

    // Category fields
    public string  $catName       = '';
    public ?int    $editingCatId  = null;

    // Brand fields
    public string  $brandName     = '';
    public ?int    $editingBrandId = null;

    protected function rules(): array
    {
        $skuUnique     = $this->editingId ? "required|unique:products,sku,{$this->editingId}" : 'required|unique:products,sku';
        $barcodeUnique = $this->editingId ? "required|unique:products,barcode,{$this->editingId}" : 'required|unique:products,barcode';

        return [
            'name'          => 'required|string|max:255',
            'sku'           => $skuUnique,
            'barcode'       => $barcodeUnique,
            'categoryId'    => 'required|exists:categories,id',
            'brandId'       => 'nullable|exists:brands,id',
            'taxRateId'     => 'nullable|exists:tax_rates,id',
            'hsnCode'       => 'nullable|string|max:20',
            'costPrice'     => 'required|numeric|min:0',
            'sellingPrice'  => 'required|numeric|min:0',
            'stockBalance'  => 'required|numeric|min:0',
            'baseUnitId'    => 'required|exists:units,id',
        ];
    }

    public function updatedBaseUnitId($value): void
    {
        // Reset selections to avoid incompatible unit conversion overrides
        $this->selectedConversions = [];
    }

    public function getGlobalConversions()
    {
        if (!$this->baseUnitId) {
            return [];
        }

        return UnitConversion::whereNull('product_id')
            ->where(function ($q) {
                $q->where('from_unit_id', $this->baseUnitId)
                  ->orWhere('to_unit_id', $this->baseUnitId);
            })
            ->with(['fromUnit', 'toUnit'])
            ->get();
    }

    public function addConversion(): void
    {
        $this->validate([
            'newConversionUnitId' => 'required|exists:units,id',
            'newConversionOperator' => 'required|in:multiply,divide',
            'newConversionFactor' => 'required|numeric|min:0.0001',
        ]);

        if ($this->newConversionUnitId == $this->baseUnitId) {
            session()->flash('conversion_error', 'Cannot add conversion to the base unit itself.');
            return;
        }

        // Don't add duplicate
        foreach ($this->selectedConversions as $c) {
            if ($c['from_unit_id'] == $this->newConversionUnitId && $c['to_unit_id'] == $this->baseUnitId) {
                session()->flash('conversion_error', 'This unit conversion is already added.');
                return;
            }
        }

        $unit = Unit::find($this->newConversionUnitId);
        $this->selectedConversions[] = [
            'from_unit_id' => $this->newConversionUnitId,
            'to_unit_id' => $this->baseUnitId,
            'short_name' => $unit->short_name,
            'name' => $unit->name,
            'operator' => $this->newConversionOperator,
            'factor' => $this->newConversionFactor,
        ];

        $this->reset(['newConversionUnitId', 'newConversionOperator', 'newConversionFactor']);
    }

    public function removeConversion(int $index): void
    {
        unset($this->selectedConversions[$index]);
        $this->selectedConversions = array_values($this->selectedConversions);
    }

    public function saveProduct(): void
    {
        $this->validate();

        $data = [
            'name'           => $this->name,
            'sku'            => $this->sku,
            'barcode'        => $this->barcode,
            'category_id'    => $this->categoryId,
            'brand_id'       => $this->brandId ?: null,
            'tax_rate_id'    => $this->taxRateId ?: null,
            'hsn_code'       => $this->hsnCode ?: null,
            'cost_price'     => $this->costPrice,
            'selling_price'  => $this->sellingPrice,
            'stock_balance' => $this->stockBalance,
            'base_unit_id'   => $this->baseUnitId,
            'unit'           => Unit::find($this->baseUnitId)?->short_name ?: 'pcs',
            'is_active'      => $this->isActive,
        ];

        \DB::transaction(function () use ($data) {
            if ($this->editingId) {
                $product = Product::findOrFail($this->editingId);
                $product->update($data);
            } else {
                $product = Product::create($data);
                // Log initial stock as adjustment
                if ($this->stockBalance > 0) {
                    app(\App\Services\StockManager::class)->addStock(
                        productId: $product->id,
                        quantity: $this->stockBalance,
                        unitId: $product->base_unit_id,
                        note: 'Initial stock entry',
                        sourceType: 'adjustment'
                    );
                }
            }

            // Sync unit conversions
            $product->unitConversions()->delete();
            foreach ($this->selectedConversions as $c) {
                $product->unitConversions()->create([
                    'from_unit_id' => $c['from_unit_id'],
                    'to_unit_id' => $c['to_unit_id'],
                    'operator' => $c['operator'],
                    'factor' => $c['factor'],
                ]);
            }
        });

        $this->resetProductForm();
        $this->showModal = false;
        session()->flash('success', 'Product saved successfully.');
    }

    public function editProduct(int $id): void
    {
        $p = Product::with(['unitConversions.fromUnit', 'unitConversions.toUnit'])->findOrFail($id);
        $this->editingId     = $id;
        $this->name          = $p->name;
        $this->sku           = $p->sku;
        $this->barcode       = $p->barcode;
        $this->categoryId    = $p->category_id;
        $this->brandId       = $p->brand_id;
        $this->taxRateId     = $p->tax_rate_id;
        $this->hsnCode       = $p->hsn_code ?? '';
        $this->costPrice     = (float) $p->cost_price;
        $this->sellingPrice  = (float) $p->selling_price;
        $this->stockBalance  = (float) $p->stock_balance;
        $this->baseUnitId    = $p->base_unit_id;
        $this->unit          = $p->unit ?? 'pcs';
        $this->isActive      = $p->is_active;

        $this->selectedConversions = $p->unitConversions->map(fn($uc) => [
            'from_unit_id' => $uc->from_unit_id,
            'to_unit_id' => $uc->to_unit_id,
            'short_name' => $uc->fromUnit->short_name ?? '',
            'name' => $uc->fromUnit->name ?? '',
            'operator' => $uc->operator,
            'factor' => (float)$uc->factor,
        ])->toArray();

        $this->showModal     = true;
    }

    public function deleteProduct(int $id): void
    {
        Product::destroy($id);
        session()->flash('success', 'Product deleted successfully.');
    }

    // Category CRUD
    public function saveCategory(): void
    {
        $this->validate(['catName' => 'required|string|max:255']);
        $slug = Str::slug($this->catName);

        if ($this->editingCatId) {
            Category::findOrFail($this->editingCatId)->update([
                'name' => $this->catName,
                'slug' => $slug
            ]);
        } else {
            Category::create([
                'name' => $this->catName,
                'slug' => $slug
            ]);
        }

        $this->reset(['catName', 'editingCatId']);
        session()->flash('success', 'Category saved successfully.');
    }

    public function editCategory(int $id): void
    {
        $c = Category::findOrFail($id);
        $this->editingCatId = $c->id;
        $this->catName = $c->name;
    }

    public function deleteCategory(int $id): void
    {
        Category::destroy($id);
        session()->flash('success', 'Category deleted successfully.');
    }

    // Brand CRUD
    public function saveBrand(): void
    {
        $this->validate(['brandName' => 'required|string|max:255']);
        $slug = Str::slug($this->brandName);

        if ($this->editingBrandId) {
            Brand::findOrFail($this->editingBrandId)->update([
                'name' => $this->brandName,
                'slug' => $slug
            ]);
        } else {
            Brand::create([
                'name' => $this->brandName,
                'slug' => $slug
            ]);
        }

        $this->reset(['brandName', 'editingBrandId']);
        session()->flash('success', 'Brand saved successfully.');
    }

    public function editBrand(int $id): void
    {
        $b = Brand::findOrFail($id);
        $this->editingBrandId = $b->id;
        $this->brandName = $b->name;
    }

    public function deleteBrand(int $id): void
    {
        Brand::destroy($id);
        session()->flash('success', 'Brand deleted successfully.');
    }

    // CSV Import
    public function importCsv(): void
    {
        // Accept csv, txt, and also application/vnd.ms-excel / octet-stream
        // which browsers on Windows commonly send for .csv files
        $this->validate([
            'csvFile' => [
                'required',
                'file',
                'max:4096',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['csv', 'txt'])) {
                        $fail('The file must be a CSV or TXT file.');
                    }
                },
            ],
        ]);

        $path = $this->csvFile->getRealPath();
        if (!$path || !file_exists($path)) {
            session()->flash('error', 'Could not read the uploaded file. Please try again.');
            return;
        }
        $file = fopen($path, 'r');
        
        $header = fgetcsv($file);
        if (!$header) {
            session()->flash('error', 'The CSV file is empty.');
            fclose($file);
            return;
        }

        // Clean headers: lowercase and trim whitespace
        $header = array_map(function ($h) {
            return trim(strtolower($h));
        }, $header);

        // Map stock_balance to stock_quantity if needed
        $header = array_map(function ($h) {
            return $h === 'stock_balance' ? 'stock_quantity' : $h;
        }, $header);

        // Required headers validation
        $required = ['name', 'sku', 'barcode', 'category', 'cost_price', 'selling_price', 'stock_quantity'];
        $missing = array_diff($required, $header);

        if (!empty($missing)) {
            session()->flash('error', 'Missing required CSV columns: ' . implode(', ', $missing));
            fclose($file);
            return;
        }

        $imported = 0;
        $skipped = 0;
        $rowNumber = 1;

        \DB::beginTransaction();
        try {
            // Pre-load units map
            $unitMap = Unit::pluck('id', 'short_name')->toArray();

            while (($row = fgetcsv($file)) !== false) {
                $rowNumber++;
                
                if (count($header) !== count($row)) {
                    $row = array_slice(array_pad($row, count($header), ''), 0, count($header));
                }
                
                $data = array_combine($header, $row);

                $name = trim($data['name'] ?? '');
                $sku = trim($data['sku'] ?? '');
                $barcode = trim($data['barcode'] ?? '');
                $categoryName = trim($data['category'] ?? '');
                $costPrice = (float)($data['cost_price'] ?? 0);
                $sellingPrice = (float)($data['selling_price'] ?? 0);
                $stockQuantity = (float)($data['stock_quantity'] ?? 0);

                if (empty($name) || empty($sku) || empty($barcode)) {
                    $skipped++;
                    continue;
                }

                // Get or create Category
                $category = null;
                if (!empty($categoryName)) {
                    $category = Category::firstOrCreate(
                        ['slug' => Str::slug($categoryName)],
                        ['name' => $categoryName]
                    );
                }

                // Get or create Brand if provided
                $brand = null;
                $brandName = trim($data['brand'] ?? '');
                if (!empty($brandName)) {
                    $brand = Brand::firstOrCreate(
                        ['slug' => Str::slug($brandName)],
                        ['name' => $brandName]
                    );
                }

                // Lookup Tax Rate if provided
                $taxRateId = null;
                $taxInput = trim($data['tax_rate'] ?? '');
                if (!empty($taxInput)) {
                    $taxVal = (float)preg_replace('/[^0-9.]/', '', $taxInput);
                    $tr = TaxRate::where('rate', $taxVal)->first();
                    if ($tr) {
                        $taxRateId = $tr->id;
                    }
                }

                // Resolve unit conversions
                $oldUnit = strtolower(trim($data['unit'] ?? 'pcs')) ?: 'pcs';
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
                }

                $baseUnitId = $unitMap[$baseUnitShort] ?? $unitMap['pcs'];

                $productData = [
                    'name'           => $name,
                    'category_id'    => $category ? $category->id : (Category::first() ? Category::first()->id : 1),
                    'brand_id'       => $brand ? $brand->id : null,
                    'tax_rate_id'    => $taxRateId,
                    'hsn_code'       => trim($data['hsn_code'] ?? '') ?: null,
                    'cost_price'     => $costPrice / $multiplier,
                    'selling_price'  => $sellingPrice / $multiplier,
                    'base_unit_id'   => $baseUnitId,
                    'unit'           => $baseUnitShort,
                    'is_active'      => strtolower(trim($data['active'] ?? '')) === 'no' ? false : true,
                ];

                $product = Product::where('sku', $sku)->orWhere('barcode', $barcode)->first();

                if ($product) {
                    $oldStock = $product->stock_balance;
                    $product->update($productData);
                    
                    if (isset($data['stock_quantity'])) {
                        $newStock = (float)($stockQuantity * $multiplier);
                        $diff = $newStock - $oldStock;
                        if ($diff != 0) {
                            $stockManager = app(\App\Services\StockManager::class);
                            if ($diff > 0) {
                                $stockManager->addStock(
                                    productId: $product->id,
                                    quantity: $diff,
                                    unitId: $product->base_unit_id,
                                    note: 'Stock adjusted via CSV import',
                                    sourceType: 'adjustment'
                                );
                            } else {
                                $stockManager->deductStock(
                                    productId: $product->id,
                                    quantity: abs($diff),
                                    unitId: $product->base_unit_id,
                                    note: 'Stock adjusted via CSV import',
                                    sourceType: 'adjustment'
                                );
                            }
                        }
                    }
                } else {
                    $productData['sku'] = $sku;
                    $productData['barcode'] = $barcode;
                    $productData['stock_balance'] = 0;
                    $newProd = Product::create($productData);

                    if ($stockQuantity > 0) {
                        app(\App\Services\StockManager::class)->addStock(
                            productId: $newProd->id,
                            quantity: (float)($stockQuantity * $multiplier),
                            unitId: $newProd->base_unit_id,
                            note: 'Initial stock entry via CSV import',
                            sourceType: 'adjustment'
                        );
                    }

                    $product = $newProd;
                }

                $imported++;
            }

            \DB::commit();
            session()->flash('success', "Import completed! Successfully imported/updated {$imported} products. Skipped {$skipped} rows.");
            $this->reset('csvFile');
        } catch (\Exception $e) {
            \DB::rollBack();
            session()->flash('error', 'Import failed on row ' . $rowNumber . ': ' . $e->getMessage());
        }

        fclose($file);
    }

    public function downloadSampleCsv()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="sample_products.csv"',
        ];

        $columns = ['name', 'sku', 'barcode', 'category', 'brand', 'cost_price', 'selling_price', 'stock_quantity', 'unit', 'tax_rate', 'hsn_code', 'active'];

        $rows = [
            ['Sample Product A', 'SKU001', '8901031200789', 'Beverages', 'Brand A', '10.00', '15.00', '100', 'pcs', '18%', '2202', 'yes'],
            ['Sample Product B', 'SKU002', '8901031200790', 'Snacks', 'Brand B', '50.00', '75.00', '20', 'kg', '12%', '1905', 'yes'],
        ];

        return response()->streamDownload(function () use ($columns, $rows) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($rows as $row) {
                fputcsv($file, $row);
            }
            fclose($file);
        }, 'sample_products.csv', $headers);
    }

    private function resetProductForm(): void
    {
        $this->reset(['name', 'sku', 'barcode', 'categoryId', 'brandId', 'taxRateId', 'hsnCode', 'costPrice',
                      'sellingPrice', 'stockBalance', 'baseUnitId', 'unit', 'isActive', 'editingId', 'selectedConversions',
                      'newConversionUnitId', 'newConversionOperator', 'newConversionFactor']);
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $products   = Product::query()
            ->when($this->search, function ($q) {
                $term = "%{$this->search}%";
                $q->where(function ($sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('sku', 'like', $term)
                        ->orWhere('barcode', 'like', $term);
                });
            })
            ->when($this->filterCatId, fn($q) => $q->where('category_id', $this->filterCatId))
            ->with(['category', 'brand', 'taxRate', 'baseUnit'])
            ->latest()
            ->paginate(20);

        $categories = Category::orderBy('name')->get();
        $brands     = Brand::orderBy('name')->get();
        $taxRates   = TaxRate::where('is_active', true)->orderBy('rate')->get();
        $units      = Unit::orderBy('name')->get();

        return view('livewire.admin.inventory-management', compact('products', 'categories', 'brands', 'taxRates', 'units'))
            ->layout('layouts.admin');
    }
}
