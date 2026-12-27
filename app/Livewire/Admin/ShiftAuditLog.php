<?php

namespace App\Livewire\Admin;

use App\Models\Shift;
use Livewire\Component;
use Livewire\WithPagination;

class ShiftAuditLog extends Component
{
    use WithPagination;

    public string $search = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $filterStatus = ''; // 'all', 'open', 'closed'
    public string $filterDiscrepancy = ''; // 'all', 'yes', 'no'

    protected $queryString = [
        'search' => ['except' => ''],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'filterStatus' => ['except' => ''],
        'filterDiscrepancy' => ['except' => ''],
    ];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDiscrepancy(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'dateFrom', 'dateTo', 'filterStatus', 'filterDiscrepancy']);
        $this->resetPage();
    }

    public function render()
    {
        $query = Shift::with('user')
            ->latest('opened_at');

        // Filter: Cashier name / Notes
        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->whereHas('user', function ($uq) {
                    $uq->where('name', 'like', '%' . $this->search . '%');
                })->orWhere('notes', 'like', '%' . $this->search . '%');
            });
        }

        // Filter: Date Range
        if (!empty($this->dateFrom)) {
            $query->where('opened_at', '>=', $this->dateFrom . ' 00:00:00');
        }
        if (!empty($this->dateTo)) {
            $query->where('opened_at', '<=', $this->dateTo . ' 23:59:59');
        }

        // Filter: Status
        if ($this->filterStatus === 'open') {
            $query->where('status', 'open');
        } elseif ($this->filterStatus === 'closed') {
            $query->where('status', 'closed');
        }

        // Filter: Discrepancy
        if ($this->filterDiscrepancy === 'yes') {
            $query->whereNotNull('cash_discrepancy')
                  ->where('cash_discrepancy', '!=', 0);
        } elseif ($this->filterDiscrepancy === 'no') {
            $query->where(function ($q) {
                $q->whereNull('cash_discrepancy')
                  ->orWhere('cash_discrepancy', 0);
            });
        }

        $shifts = $query->paginate(15);

        return view('livewire.admin.shift-audit-log', compact('shifts'))
            ->layout('layouts.admin');
    }
}
