<div>
    @if(session('success'))
    <div class="alert alert-success">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-error">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <div class="page-header">
        <div>
            <h1 class="page-title">Staff &amp; users</h1>
            <p class="page-subtitle">Store administrators and cashier register logins</p>
        </div>
        @if(session("demo_id"))
            <small>Demo accounts are read-only</small>
        @else
        <button wire:click="openCreateModal" class="btn btn-accent">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New user
        </button>
        @endif
    </div>

    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl" style="min-width:700px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Created</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                    <tr>
                        <td style="font-weight:500;color:var(--color-text);">{{ $u->name }}</td>
                        <td style="color:var(--color-muted);">{{ $u->email }}</td>
                        <td><span class="badge {{ $u->role==='admin' ? 'badge-admin' : 'badge-cashier' }}">{{ ucfirst($u->role) }}</span></td>
                        <td class="mono" style="color:var(--color-muted);font-size:0.75rem;">{{ $u->created_at->format('d M Y') }}</td>
                        <td style="text-align:right;">
                            <button @disabled(session('demo_id')) wire:click="edit({{ $u->id }})" class="btn btn-ghost btn-sm">Edit</button>
                            @if($u->id !== auth()->id())
                            <button @disabled(session('demo_id')) wire:click="delete({{ $u->id }})" wire:confirm="Delete this user?" class="btn btn-danger btn-sm" style="margin-left:0.3rem;">Delete</button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:1rem;border-top:1px solid var(--color-border);">{{ $users->links() }}</div>
    </div>

    @if($showModal)
    <div class="modal-overlay">
        <div class="modal-box">
            <h2 class="modal-title">{{ $editingId ? 'Edit user' : 'Create user' }}</h2>
            <form wire:submit.prevent="{{ $editingId ? 'update' : 'create' }}" style="display:grid;gap:0.875rem;">
                <div>
                    <label class="form-label">Name</label>
                    <input type="text" wire:model="name" class="form-input">
                    @error('name') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" wire:model="email" class="form-input">
                    @error('email') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Password {{ $editingId ? '(leave blank to keep)' : '' }}</label>
                    <input type="password" wire:model="password" class="form-input">
                    @error('password') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Role</label>
                    <select wire:model="role" class="form-input">
                        <option value="cashier">Cashier</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div style="display:flex;gap:0.75rem;margin-top:0.5rem;">
                    <button type="button" wire:click="$set('showModal',false)" class="btn btn-ghost" style="flex:1;justify-content:center;">Cancel</button>
                    <button type="submit" class="btn btn-accent" style="flex:1;justify-content:center;">{{ $editingId ? 'Update' : 'Create' }}</button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
