<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\SaleItem;
use Livewire\Component;
use Livewire\WithPagination;

class TopProductsReport extends Component
{
    use WithPagination;

    public string $dateFrom = '';
    public string $dateTo = '';
    public int $categoryId = 0;
    public string $search = '';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $from = $this->dateFrom . ' 00:00:00';
        $to = $this->dateTo . ' 23:59:59';

        $categories = Category::orderBy('name')->get();

        $query = SaleItem::join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereBetween('sales.paid_at', [$from, $to])
            ->where('sales.is_refunded', false)
            ->when($this->categoryId, fn($q) => $q->where('products.category_id', $this->categoryId))
            ->when($this->search, fn($q) => $q->where(function($sq) {
                $sq->where('products.name', 'like', "%{$this->search}%")
                  ->orWhere('products.sku', 'like', "%{$this->search}%");
            }))
            ->selectRaw('
                products.name,
                products.sku,
                products.unit,
                products.stock_balance as stock,
                categories.name as category_name,
                SUM(sale_items.quantity) as qty_sold,
                SUM(sale_items.total_price) as revenue,
                AVG(sale_items.total_price / sale_items.quantity) as avg_price
            ')
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.unit', 'products.stock_balance', 'categories.name')
            ->orderByDesc('revenue');

        $topProducts = $query->paginate(20);

        return view('livewire.admin.top-products-report', [
            'topProducts' => $topProducts,
            'categories' => $categories,
        ])->layout('layouts.admin');
    }
}
