<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Services\StockManager;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CsvImportController extends Controller
{
    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => [
                'required',
                'file',
                'max:4096',
                function ($attribute, $value, $fail) {
                    $ext = strtolower($value->getClientOriginalExtension());
                    if (!in_array($ext, ['csv', 'txt'])) {
                        $fail('The file must be a CSV (.csv) or text (.txt) file.');
                    }
                },
            ],
        ]);

        $path = $request->file('csv_file')->getRealPath();

        if (!$path || !file_exists($path)) {
            return back()->with('csv_error', 'Could not read the uploaded file. Please try again.');
        }

        $file = fopen($path, 'r');

        $header = fgetcsv($file);
        if (!$header) {
            fclose($file);
            return back()->with('csv_error', 'The CSV file is empty.');
        }

        // Normalize headers
        $header = array_map(fn($h) => trim(strtolower($h)), $header);
        $header = array_map(fn($h) => $h === 'stock_balance' ? 'stock_quantity' : $h, $header);

        $required = ['name', 'sku', 'barcode', 'category', 'cost_price', 'selling_price', 'stock_quantity'];
        $missing  = array_diff($required, $header);

        if (!empty($missing)) {
            fclose($file);
            return back()->with('csv_error', 'Missing required CSV columns: ' . implode(', ', $missing));
        }

        $imported  = 0;
        $skipped   = 0;
        $rowNumber = 1;

        \DB::beginTransaction();
        try {
            $unitMap = Unit::pluck('id', 'short_name')->toArray();

            while (($row = fgetcsv($file)) !== false) {
                $rowNumber++;

                if (count($header) !== count($row)) {
                    $row = array_slice(array_pad($row, count($header), ''), 0, count($header));
                }

                $data = array_combine($header, $row);

                $name          = trim($data['name'] ?? '');
                $sku           = trim($data['sku'] ?? '');
                $barcode       = trim($data['barcode'] ?? '');
                $categoryName  = trim($data['category'] ?? '');
                $costPrice     = (float) ($data['cost_price'] ?? 0);
                $sellingPrice  = (float) ($data['selling_price'] ?? 0);
                $stockQuantity = (float) ($data['stock_quantity'] ?? 0);

                if (empty($name) || empty($sku) || empty($barcode)) {
                    $skipped++;
                    continue;
                }

                // Resolve Category
                $category = null;
                if (!empty($categoryName)) {
                    $category = Category::firstOrCreate(
                        ['slug' => Str::slug($categoryName)],
                        ['name' => $categoryName]
                    );
                }

                // Resolve Brand
                $brand     = null;
                $brandName = trim($data['brand'] ?? '');
                if (!empty($brandName)) {
                    $brand = Brand::firstOrCreate(
                        ['slug' => Str::slug($brandName)],
                        ['name' => $brandName]
                    );
                }

                // Resolve Tax Rate
                $taxRateId = null;
                $taxInput  = trim($data['tax_rate'] ?? '');
                if (!empty($taxInput)) {
                    $taxVal = (float) preg_replace('/[^0-9.]/', '', $taxInput);
                    $tr     = TaxRate::where('rate', $taxVal)->first();
                    if ($tr) {
                        $taxRateId = $tr->id;
                    }
                }

                // Resolve base unit
                $oldUnit      = strtolower(trim($data['unit'] ?? 'pcs')) ?: 'pcs';
                $baseUnitShort = 'pcs';
                $multiplier    = 1;

                if ($oldUnit === 'kg') {
                    $baseUnitShort = 'g';
                    $multiplier    = 1000;
                } elseif ($oldUnit === 'ltr') {
                    $baseUnitShort = 'ml';
                    $multiplier    = 1000;
                } elseif ($oldUnit === 'dozen') {
                    $baseUnitShort = 'pcs';
                    $multiplier    = 12;
                } elseif ($oldUnit === 'bottle') {
                    $baseUnitShort = 'bottle';
                    $multiplier    = 1;
                }

                $baseUnitId = $unitMap[$baseUnitShort] ?? ($unitMap['pcs'] ?? null);

                $productData = [
                    'name'         => $name,
                    'category_id'  => $category ? $category->id : (Category::first()?->id ?? 1),
                    'brand_id'     => $brand?->id,
                    'tax_rate_id'  => $taxRateId,
                    'hsn_code'     => trim($data['hsn_code'] ?? '') ?: null,
                    'cost_price'   => $costPrice / $multiplier,
                    'selling_price'=> $sellingPrice / $multiplier,
                    'base_unit_id' => $baseUnitId,
                    'unit'         => $baseUnitShort,
                    'is_active'    => strtolower(trim($data['active'] ?? '')) === 'no' ? false : true,
                ];

                $product = Product::where('sku', $sku)->orWhere('barcode', $barcode)->first();

                if ($product) {
                    $oldStock = $product->stock_balance;
                    $product->update($productData);

                    if (isset($data['stock_quantity'])) {
                        $newStock = (float) ($stockQuantity * $multiplier);
                        $diff     = $newStock - $oldStock;
                        if ($diff != 0) {
                            $stockManager = app(StockManager::class);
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
                    $productData['sku']           = $sku;
                    $productData['barcode']       = $barcode;
                    $productData['stock_balance'] = 0;
                    $newProd                      = Product::create($productData);

                    if ($stockQuantity > 0) {
                        app(StockManager::class)->addStock(
                            productId: $newProd->id,
                            quantity: (float) ($stockQuantity * $multiplier),
                            unitId: $newProd->base_unit_id,
                            note: 'Initial stock entry via CSV import',
                            sourceType: 'adjustment'
                        );
                    }
                }

                $imported++;
            }

            \DB::commit();
            fclose($file);

            return back()->with('success', "Import completed! Successfully imported/updated {$imported} products. Skipped {$skipped} rows.");

        } catch (\Exception $e) {
            \DB::rollBack();
            fclose($file);
            return back()->with('csv_error', 'Import failed on row ' . $rowNumber . ': ' . $e->getMessage());
        }
    }
}
