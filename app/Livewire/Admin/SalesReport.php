<?php

namespace App\Livewire\Admin;

use App\Models\Sale;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReport extends Component
{
    use WithPagination;

    public string $dateFrom  = '';
    public string $dateTo    = '';
    public string $groupBy   = 'day';   // day | product | category | cashier | payment
    public string $search    = '';

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo   = now()->toDateString();
    }

    public function export()
    {
        $rows   = $this->getSalesData();
        $csv    = "Receipt,Date,Cashier,Customer,Payment,Items,Tax,Discount,Total\n";
        foreach ($rows as $row) {
            $csv .= implode(',', [
                $row->receipt_number,
                $row->paid_at->toDateTimeString(),
                $row->cashier ?? '—',
                $row->customer ?? '—',
                $row->payment_method,
                $row->item_count,
                $row->tax_amount,
                $row->discount_amount,
                $row->total_amount,
            ]) . "\n";
        }
        $filename = "sales-report-{$this->dateFrom}-to-{$this->dateTo}.csv";
        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function getSalesData()
    {
        return Sale::with(['user', 'customer', 'items'])
            ->whereBetween('paid_at', [$this->dateFrom . ' 00:00:00', $this->dateTo . ' 23:59:59'])
            ->when($this->search, fn($q) => $q->where('receipt_number', 'like', "%{$this->search}%"))
            ->selectRaw("
                sales.*,
                (SELECT name FROM users WHERE users.id = sales.user_id) as cashier,
                (SELECT name FROM customers WHERE customers.id = sales.customer_id) as customer,
                (SELECT COUNT(*) FROM sale_items WHERE sale_items.sale_id = sales.id) as item_count
            ")->get();
    }

    public function render()
    {
        $from = $this->dateFrom . ' 00:00:00';
        $to   = $this->dateTo . ' 23:59:59';

        // Aggregates
        $totalRevenue      = Sale::whereBetween('paid_at', [$from, $to])->where('is_refunded', false)->sum('total_amount');
        $totalTax          = Sale::whereBetween('paid_at', [$from, $to])->where('is_refunded', false)->sum('tax_amount');
        $totalDiscount     = Sale::whereBetween('paid_at', [$from, $to])->sum('discount_amount');
        $totalTransactions = Sale::whereBetween('paid_at', [$from, $to])->where('is_refunded', false)->count();
        $totalRefunds      = Sale::whereBetween('paid_at', [$from, $to])->where('is_refunded', true)->count();

        // Payment method breakdown
        $paymentBreakdown = Sale::whereBetween('paid_at', [$from, $to])
            ->where('is_refunded', false)
            ->selectRaw('payment_method, COUNT(*) as count, SUM(total_amount) as total')
            ->groupBy('payment_method')
            ->get();

        // Top products
        $topProducts = \App\Models\SaleItem::join('products', 'sale_items.product_id', '=', 'products.id')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->whereBetween('sales.paid_at', [$from, $to])
            ->where('sales.is_refunded', false)
            ->selectRaw('products.name, products.unit, SUM(sale_items.quantity) as qty_sold, SUM(sale_items.total_price) as revenue')
            ->groupBy('products.id', 'products.name', 'products.unit')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        // Sales per day
        $dailySales = Sale::whereBetween('paid_at', [$from, $to])
            ->where('is_refunded', false)
            ->selectRaw("strftime('%Y-%m-%d', paid_at) as sale_date, COUNT(*) as count, SUM(total_amount) as total")
            ->groupBy('sale_date')
            ->orderBy('sale_date')
            ->get();

        // Latest 10 transactions
        $sales = Sale::with(['user', 'customer'])
            ->whereBetween('paid_at', [$from, $to])
            ->when($this->search, fn($q) => $q->where('receipt_number', 'like', "%{$this->search}%"))
            ->latest('paid_at')
            ->limit(10)
            ->get();

        return view('livewire.admin.sales-report', compact(
            'totalRevenue', 'totalTax', 'totalDiscount', 'totalTransactions',
            'totalRefunds', 'paymentBreakdown', 'topProducts', 'dailySales', 'sales'
        ))->layout('layouts.admin');
    }

    public function refund(int $saleId): void
    {
        $sale = Sale::findOrFail($saleId);
        try {
            $sale->refund();
            session()->flash('success', 'Sale successfully refunded.');
        } catch (\Exception $e) {
            session()->flash('error', 'Refund failed: ' . $e->getMessage());
        }
    }
}
