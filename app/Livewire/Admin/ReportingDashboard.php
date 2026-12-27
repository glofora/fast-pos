<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\Sale;
use App\Models\Shift;
use Livewire\Component;
use Livewire\WithPagination;

class ReportingDashboard extends Component
{
    use WithPagination;

    public string $dateFrom = '';
    public string $dateTo   = '';
    public int    $lowStockThreshold = 10;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo   = now()->toDateString();
    }

    public function render()
    {
        $salesQuery = Sale::whereBetween('paid_at', [
            $this->dateFrom . ' 00:00:00',
            $this->dateTo   . ' 23:59:59',
        ]);

        $totalRevenue      = $salesQuery->sum('total_amount');
        $totalTransactions = $salesQuery->count();

        // Gross profit = sum(item.qty * (selling - cost)) across filtered sales
        $grossProfit = Sale::join('sale_items', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->whereBetween('sales.paid_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->selectRaw('SUM(sale_items.quantity * (sale_items.unit_price - products.cost_price)) as profit')
            ->value('profit') ?? 0;

        $lowStockProducts = Product::where('stock_balance', '<=', $this->lowStockThreshold)
            ->where('is_active', true)
            ->orderBy('stock_balance')
            ->get();

        $recentShifts = Shift::with('user')
            ->latest()
            ->limit(10)
            ->get();

        // Top 10 products query
        $topProducts = \App\Models\SaleItem::join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereBetween('sales.paid_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->where('sales.is_refunded', false)
            ->selectRaw('products.name, products.unit, SUM(sale_items.quantity) as qty_sold, SUM(sale_items.total_price) as revenue')
            ->groupBy('products.id', 'products.name', 'products.unit')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        return view('livewire.admin.reporting-dashboard', compact(
            'totalRevenue', 'totalTransactions', 'grossProfit',
            'lowStockProducts', 'recentShifts', 'topProducts'
        ))->layout('layouts.admin');
    }
}
