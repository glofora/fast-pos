<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class UserManagement extends Component
{
    use WithPagination;

    public string $name     = '';
    public string $email    = '';
    public string $password = '';
    public string $role     = 'cashier';
    public ?int   $editingId = null;
    public bool   $showModal = false;

    protected function rules(): array
    {
        $passwordRule = $this->editingId ? 'nullable|min:8' : 'required|min:8';
        $emailUnique  = $this->editingId
            ? "required|email|unique:users,email,{$this->editingId}"
            : 'required|email|unique:users,email';

        return [
            'name'     => 'required|string|max:255',
            'email'    => $emailUnique,
            'password' => $passwordRule,
            'role'     => 'required|in:admin,cashier',
        ];
    }

    public function create(): void
    {
        abort_if(session()->has('demo_id'), 403);
        $this->validate();

        User::create([
            'name'     => $this->name,
            'email'    => $this->email,
            'password' => bcrypt($this->password),
            'role'     => $this->role,
        ]);

        $this->reset(['name', 'email', 'password', 'role', 'editingId']);
        $this->showModal = false;
        session()->flash('success', 'User created successfully.');
    }

    public function edit(int $id): void
    {
        $user = User::findOrFail($id);
        $this->editingId = $id;
        $this->name      = $user->name;
        $this->email     = $user->email;
        $this->role      = $user->role;
        $this->password  = '';
        $this->showModal = true;
    }

    public function update(): void
    {
        abort_if(session()->has('demo_id'), 403);
        $this->validate();

        $user = User::findOrFail($this->editingId);
        $data = ['name' => $this->name, 'email' => $this->email, 'role' => $this->role];
        if ($this->password) {
            $data['password'] = bcrypt($this->password);
        }
        $user->update($data);

        $this->reset(['name', 'email', 'password', 'role', 'editingId']);
        $this->showModal = false;
        session()->flash('success', 'User updated successfully.');
    }

    public function delete(int $id): void
    {
        abort_if(session()->has('demo_id'), 403);
        if ($id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');
            return;
        }
        User::findOrFail($id)->delete();
        session()->flash('success', 'User deleted successfully.');
    }

    public function openCreateModal(): void
    {
        $this->reset(['name', 'email', 'password', 'role', 'editingId']);
        $this->showModal = true;
    }

    public function render()
    {
        $users = User::latest()->paginate(15);
        return view('livewire.admin.user-management', compact('users'))
            ->layout('layouts.admin');
    }
}
