<?php

namespace App\Livewire\Admin;

use App\Models\Customer;
use Livewire\Component;
use Livewire\WithPagination;

class CustomerManagement extends Component
{
    use WithPagination;

    public string  $name          = '';
    public string  $phone         = '';
    public string  $email         = '';
    public string  $address       = '';
    public string  $notes         = '';
    public bool    $showModal     = false;
    public ?int    $editingId     = null;
    public string  $search        = '';

    // Credit settlement
    public float   $settleAmount  = 0;
    public ?int    $settleCustomerId = null;
    public ?int    $viewingCustomerId = null;

    protected function rules(): array
    {
        $phoneUnique = $this->editingId
            ? "nullable|string|unique:customers,phone,{$this->editingId}"
            : 'nullable|string|unique:customers,phone';
        return [
            'name'    => 'required|string|max:255',
            'phone'   => $phoneUnique,
            'email'   => 'nullable|email',
            'address' => 'nullable|string|max:500',
        ];
    }

    public function save(): void
    {
        $this->validate();
        $data = ['name' => $this->name, 'phone' => $this->phone ?: null, 'email' => $this->email ?: null, 'address' => $this->address, 'notes' => $this->notes];
        if ($this->editingId) {
            Customer::findOrFail($this->editingId)->update($data);
        } else {
            Customer::create($data);
        }
        $this->reset(['name', 'phone', 'email', 'address', 'notes', 'editingId']);
        $this->showModal = false;
        session()->flash('success', 'Customer saved.');
    }

    public function edit(int $id): void
    {
        $c = Customer::findOrFail($id);
        $this->editingId = $id;
        $this->name      = $c->name;
        $this->phone     = $c->phone ?? '';
        $this->email     = $c->email ?? '';
        $this->address   = $c->address ?? '';
        $this->notes     = $c->notes ?? '';
        $this->showModal = true;
    }

    public function delete(int $id): void
    {
        Customer::findOrFail($id)->delete();
        session()->flash('success', 'Customer deleted.');
    }

    public function settleCredit(): void
    {
        $this->validate(['settleAmount' => 'required|numeric|min:0.01']);
        Customer::findOrFail($this->settleCustomerId)->settleCredit($this->settleAmount);
        $this->reset(['settleAmount', 'settleCustomerId']);
        session()->flash('success', 'Credit settled.');
    }

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $customers = Customer::query()
            ->when($this->search, fn($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%"))
            ->latest()
            ->paginate(15);
        return view('livewire.admin.customer-management', compact('customers'))
            ->layout('layouts.admin');
    }
}
