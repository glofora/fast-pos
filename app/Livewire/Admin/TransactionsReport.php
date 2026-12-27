<?php

namespace App\Livewire\Admin;

use App\Models\Sale;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionsReport extends Component
{
    use WithPagination;

    public string $dateFrom = '';
    public string $dateTo = '';
    public string $search = '';
    public string $paymentMethod = '';
    public string $status = ''; // all | paid | refunded
    public ?Sale $selectedSale = null;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->toDateString();
        $this->dateTo = now()->toDateString();
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function showSaleDetails(int $saleId): void
    {
        $this->selectedSale = Sale::with(['user', 'customer', 'items.product', 'refundedBy'])
            ->findOrFail($saleId);
    }

    public function closeSaleDetails(): void
    {
        $this->selectedSale = null;
    }

    public function refund(int $saleId): void
    {
        $sale = Sale::findOrFail($saleId);
        try {
            $sale->refund();
            session()->flash('success', 'Sale successfully refunded.');
            
            // Refresh details view if it is open
            if ($this->selectedSale && $this->selectedSale->id === $saleId) {
                $this->showSaleDetails($saleId);
            }
        } catch (\Exception $e) {
            session()->flash('error', 'Refund failed: ' . $e->getMessage());
        }
    }

    public function export()
    {
        $from = $this->dateFrom . ' 00:00:00';
        $to = $this->dateTo . ' 23:59:59';

        $rows = Sale::with(['user', 'customer'])
            ->whereBetween('paid_at', [$from, $to])
            ->when($this->search, function ($q) {
                $q->where(function ($sq) {
                    $sq->where('receipt_number', 'like', "%{$this->search}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$this->search}%"))
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->paymentMethod, fn($q) => $q->where('payment_method', $this->paymentMethod))
            ->when($this->status === 'paid', fn($q) => $q->where('is_refunded', false))
            ->when($this->status === 'refunded', fn($q) => $q->where('is_refunded', true))
            ->latest('paid_at')
            ->get();

        $csv = "Receipt,Date,Cashier,Customer,Payment,Subtotal,Discount,Tax,Total,Status\n";
        foreach ($rows as $row) {
            $subtotal = $row->total_amount - $row->tax_amount + $row->discount_amount;
            $csv .= implode(',', [
                $row->receipt_number,
                $row->paid_at->toDateTimeString(),
                $row->user->name ?? '—',
                $row->customer->name ?? 'Walk-in',
                $row->payment_method,
                $subtotal,
                $row->discount_amount,
                $row->tax_amount,
                $row->total_amount,
                $row->is_refunded ? 'Refunded' : 'Paid',
            ]) . "\n";
        }
        $filename = "transactions-export-{$this->dateFrom}-to-{$this->dateTo}.csv";
        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $filename, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function render()
    {
        $from = $this->dateFrom . ' 00:00:00';
        $to = $this->dateTo . ' 23:59:59';

        $sales = Sale::with(['user', 'customer'])
            ->whereBetween('paid_at', [$from, $to])
            ->when($this->search, function ($q) {
                $q->where(function ($sq) {
                    $sq->where('receipt_number', 'like', "%{$this->search}%")
                        ->orWhereHas('customer', fn($c) => $c->where('name', 'like', "%{$this->search}%"))
                        ->orWhereHas('user', fn($u) => $u->where('name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->paymentMethod, fn($q) => $q->where('payment_method', $this->paymentMethod))
            ->when($this->status === 'paid', fn($q) => $q->where('is_refunded', false))
            ->when($this->status === 'refunded', fn($q) => $q->where('is_refunded', true))
            ->latest('paid_at')
            ->paginate(20);

        return view('livewire.admin.transactions-report', [
            'sales' => $sales
        ])->layout('layouts.admin');
    }
}
