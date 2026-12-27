<?php

namespace App\Livewire;

use App\Models\Shift;
use Livewire\Component;

class ShiftManagement extends Component
{
    // For opening a shift
    public float $openingBalance = 0;

    // For closing a shift
    public float $actualClosingBalance = 0;
    public string $closeNotes = '';

    public bool $showCloseModal = false;

    public function openShift(): void
    {
        $this->validate(['openingBalance' => 'required|numeric|min:0']);

        // Only one open shift per user
        if (auth()->user()->activeShift()) {
            session()->flash('error', 'You already have an open shift.');
            return;
        }

        Shift::create([
            'user_id'                  => auth()->id(),
            'opened_at'                => now(),
            'opening_balance'          => $this->openingBalance,
            'cash_sales'               => 0,
            'digital_sales'            => 0,
            'expected_closing_balance' => $this->openingBalance,
            'status'                   => 'open',
        ]);

        session()->flash('success', 'Shift opened successfully! Redirecting to POS...');
        $this->redirect(route('pos'));
    }

    public function closeShift(): void
    {
        $this->validate(['actualClosingBalance' => 'required|numeric|min:0']);

        $shift = auth()->user()->activeShift();
        if (!$shift) {
            session()->flash('error', 'No active shift found.');
            return;
        }

        $shift->closeShift($this->actualClosingBalance, $this->closeNotes ?: null);

        $this->showCloseModal = false;
        session()->flash('success', 'Shift closed successfully. Z-Report generated.');
    }

    public function render()
    {
        $user          = auth()->user();
        $activeShift   = $user->activeShift();
        $recentShifts  = $user->shifts()->latest()->take(5)->get();
        $closedShift   = null;

        // Pass last closed shift for Z-Report display
        if (session('success') && str_contains(session('success'), 'Z-Report')) {
            $closedShift = $user->shifts()->where('status', 'closed')->latest()->first();
        }

        return view('livewire.shift-management', compact('activeShift', 'recentShifts', 'closedShift'))
            ->layout('layouts.pos');
    }
}
