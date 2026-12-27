<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\InventoryLedger;
use Livewire\Component;

class ProfitLossReport extends Component
{
    public string $dateFrom = '';
    public string $dateTo   = '';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo   = now()->toDateString();
    }

    public function render()
    {
        $fromStr = $this->dateFrom . ' 00:00:00';
        $toStr   = $this->dateTo   . ' 23:59:59';

        // 1. Sales & Revenue Calculations
        $salesQuery = Sale::whereBetween('paid_at', [$fromStr, $toStr]);
        
        $totalSalesCount = (int) $salesQuery->count();
        $grossRevenue    = (float) $salesQuery->sum('total_amount');
        $taxCollected    = (float) $salesQuery->sum('tax_amount');
        $discountsGiven  = (float) $salesQuery->sum('discount_amount');
        
        // Net sales revenue = Gross revenue minus tax (since tax is liability, not revenue)
        // But for simplicity of retail POS: Revenue is total sales minus tax collected, or total sales including tax.
        // Let's show both clearly!
        $netRevenue = max(0, $grossRevenue - $taxCollected);

        // 2. Cost of Goods Sold (COGS)
        // Calculated as: sum(sale_items.quantity * products.cost_price)
        $cogs = (float) SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->whereBetween('sales.paid_at', [$fromStr, $toStr])
            ->selectRaw('SUM(sale_items.quantity * products.cost_price) as total_cogs')
            ->value('total_cogs') ?? 0;

        // 3. Gross Profit
        $grossProfit = max(0, $grossRevenue - $cogs);

        // 4. Stock Purchase Expenses
        // Calculated as: sum(inventory_ledgers.quantity_delta * products.cost_price) where source_type = 'purchase'
        $purchases = (float) InventoryLedger::join('products', 'inventory_ledgers.product_id', '=', 'products.id')
            ->where('inventory_ledgers.source_type', 'purchase')
            ->whereBetween('inventory_ledgers.created_at', [$fromStr, $toStr])
            ->selectRaw('SUM(inventory_ledgers.quantity_delta * products.cost_price) as total_purchases')
            ->value('total_purchases') ?? 0;

        // 5. Net Operating Income (Gross Profit minus Purchase Outlays)
        $netProfit = $grossProfit - $purchases;

        // 6. Product-wise Breakdowns
        // List products with sales qty, sales revenue, COGS, purchases qty, and purchase value in this range
        $productBreakdowns = Product::select('id', 'name', 'sku', 'unit', 'cost_price', 'selling_price')
            ->get()
            ->map(function ($product) use ($fromStr, $toStr) {
                // Sales for this product
                $salesData = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
                    ->where('sale_items.product_id', $product->id)
                    ->whereBetween('sales.paid_at', [$fromStr, $toStr])
                    ->selectRaw('SUM(sale_items.quantity) as qty_sold, SUM(sale_items.total_price) as revenue')
                    ->first();

                // Purchases for this product
                $purchaseQty = InventoryLedger::where('product_id', $product->id)
                    ->where('source_type', 'purchase')
                    ->whereBetween('created_at', [$fromStr, $toStr])
                    ->sum('quantity_delta');

                $qtySold = (float) ($salesData->qty_sold ?? 0);
                $revenue = (float) ($salesData->revenue ?? 0);
                $productCogs = $qtySold * $product->cost_price;
                $productProfit = $revenue - $productCogs;
                $purchaseValue = $purchaseQty * $product->cost_price;

                return [
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'unit' => $product->unit,
                    'qty_sold' => $qtySold,
                    'revenue' => $revenue,
                    'cogs' => $productCogs,
                    'profit' => $productProfit,
                    'purchase_qty' => (float) $purchaseQty,
                    'purchase_value' => $purchaseValue,
                ];
            })
            // Filter out items that had no activity to keep the table clean
            ->filter(fn($item) => $item['qty_sold'] > 0 || $item['purchase_qty'] > 0)
            ->values();

        return view('livewire.admin.profit-loss-report', compact(
            'totalSalesCount',
            'grossRevenue',
            'taxCollected',
            'discountsGiven',
            'netRevenue',
            'cogs',
            'grossProfit',
            'purchases',
            'netProfit',
            'productBreakdowns'
        ))->layout('layouts.admin');
    }
}
