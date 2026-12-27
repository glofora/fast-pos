<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\SaleItem;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class CanceledItemsReport extends Component
{
    use WithPagination;

    public string $dateFrom = '';
    public string $dateTo = '';
    public int $categoryId = 0;
    public string $search = '';
    public int $refundedById = 0;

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
        $users = User::orderBy('name')->get();

        $query = SaleItem::join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->leftJoin('users', 'sales.refunded_by', '=', 'users.id')
            ->whereBetween('sales.paid_at', [$from, $to])
            ->where('sales.is_refunded', true)
            ->when($this->categoryId, fn($q) => $q->where('products.category_id', $this->categoryId))
            ->when($this->refundedById, fn($q) => $q->where('sales.refunded_by', $this->refundedById))
            ->when($this->search, function ($q) {
                $q->where(function ($sq) {
                    $sq->where('products.name', 'like', "%{$this->search}%")
                        ->orWhere('products.sku', 'like', "%{$this->search}%")
                        ->orWhere('sales.receipt_number', 'like', "%{$this->search}%");
                });
            })
            ->selectRaw('
                sale_items.id,
                sales.receipt_number,
                sales.refunded_at,
                users.name as refunded_by_name,
                products.name as product_name,
                products.sku as product_sku,
                products.unit as product_unit,
                sale_items.quantity,
                sale_items.unit_price,
                sale_items.total_price
            ')
            ->latest('sales.refunded_at');

        $canceledItems = $query->paginate(20);

        return view('livewire.admin.canceled-items-report', [
            'canceledItems' => $canceledItems,
            'categories' => $categories,
            'users' => $users,
        ])->layout('layouts.admin');
    }
}
