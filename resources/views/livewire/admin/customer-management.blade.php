<div>
    @if(session('success'))
    <div class="alert alert-success" style="margin-bottom:1rem;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-error" style="margin-bottom:1rem;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    {{-- Top Header Section --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Customers &amp; khata</h1>
            <p class="page-subtitle">Store credit balances, loyalty points, and customer contact records</p>
        </div>
        <button wire:click="$set('showModal', true)" class="btn btn-accent">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            New customer
        </button>
    </div>

    {{-- Search Bar --}}
    <div class="card" style="padding:0.75rem 1rem;margin-bottom:1rem;">
        <div style="display:flex;gap:0.75rem;align-items:center;width:100%;">
            <div style="flex:1;max-width:440px;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name, phone, or email" class="form-input">
            </div>
        </div>
    </div>

    {{-- Table Card --}}
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl" style="margin:0;width:100%;min-width:900px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th style="text-align:right;">Outstanding khata</th>
                        <th style="text-align:right;">Loyalty points</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $c)
                        @php
                            $nameParts = explode(' ', $c->name ?? 'Customer');
                            $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts)-1] ?? '', 0, 1));
                        @endphp
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:0.625rem;">
                                    <div class="mono" style="width:28px;height:28px;border-radius:4px;background:var(--color-surface2);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;font-weight:600;color:var(--color-text);font-size:0.72rem;flex-shrink:0;">
                                        {{ $initials }}
                                    </div>
                                    <div style="display:flex;flex-direction:column;">
                                        <span style="font-weight:500;color:var(--color-text);">{{ $c->name }}</span>
                                        <span class="mono" style="font-size:0.68rem;color:var(--color-muted);">ID #{{ $c->id }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="mono" style="color:var(--color-text-secondary);font-size:0.8rem;">
                                {{ $c->phone ?? '—' }}
                            </td>

                            <td style="color:var(--color-muted);font-size:0.8rem;">
                                {{ $c->email ?? '—' }}
                            </td>

                            <td class="mono tabular" style="text-align:right;font-weight:600;color:{{ $c->credit_balance > 0 ? 'var(--color-danger)' : 'var(--color-success)' }};">
                                ₹{{ number_format($c->credit_balance, 2) }}
                            </td>

                            <td class="mono tabular" style="text-align:right;font-weight:500;color:var(--color-accent-text);">
                                {{ number_format($c->loyalty_points, 2) }} pts
                            </td>

                            <td style="text-align:right;">
                                <div style="display:inline-flex;align-items:center;gap:0.35rem;">
                                    <button wire:click="$set('viewingCustomerId', {{ $c->id }})" class="btn btn-ghost btn-sm">Info</button>
                                    <button wire:click="edit({{ $c->id }})" class="btn btn-ghost btn-sm">Edit</button>
                                    @if($c->credit_balance > 0)
                                        <button wire:click="$set('settleCustomerId', {{ $c->id }})" class="btn btn-accent btn-sm">Settle</button>
                                    @endif
                                    <button wire:click="delete({{ $c->id }})" wire:confirm="Are you sure you want to delete this customer?" class="btn btn-danger btn-sm">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2rem;color:var(--color-muted);">No customer records match this query</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination links --}}
    @if ($customers->hasPages())
        <div class="card" style="padding:0.625rem 1rem;margin-top:0.5rem;">
            {{ $customers->links() }}
        </div>
    @endif

    {{-- Save Customer Modal --}}
    @if($showModal)
    <div class="modal-overlay">
        <div class="modal-box" style="max-width:480px;">
            <h2 class="modal-title">{{ $editingId ? 'Edit customer account' : 'New customer account' }}</h2>
            <form wire:submit.prevent="save" style="display:grid;gap:0.75rem;">
                <div>
                    <label class="form-label">Full name</label>
                    <input type="text" wire:model="name" class="form-input">
                    @error('name') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Phone number</label>
                    <input type="text" wire:model="phone" class="form-input mono" placeholder="9876543210">
                    @error('phone') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Email address</label>
                    <input type="email" wire:model="email" class="form-input">
                    @error('email') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Address</label>
                    <textarea wire:model="address" class="form-input" rows="2"></textarea>
                    @error('address') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="form-label">Notes</label>
                    <input type="text" wire:model="notes" class="form-input">
                </div>
                <div style="display:flex;gap:0.5rem;margin-top:0.75rem;">
                    <button type="button" wire:click="$set('showModal',false)" class="btn btn-ghost" style="flex:1;justify-content:center;">Cancel</button>
                    <button type="submit" class="btn btn-accent" style="flex:1.2;justify-content:center;">Save customer</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- Settle Credit Modal --}}
    @if($settleCustomerId)
    @php $customerToSettle = \App\Models\Customer::find($settleCustomerId); @endphp
    <div class="modal-overlay">
        <div class="modal-box" style="max-width:380px;">
            <h2 class="modal-title">Settle credit balance</h2>
            @if($customerToSettle)
            <div style="background:var(--color-surface2);border-radius:6px;padding:0.75rem;margin-bottom:1rem;font-size:0.8125rem;border:1px solid var(--color-border);">
                <div style="display:flex;justify-content:space-between;margin-bottom:0.25rem;">
                    <span style="color:var(--color-muted);">Customer</span>
                    <strong style="font-weight:600;color:var(--color-text);">{{ $customerToSettle->name }}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;">
                    <span style="color:var(--color-muted);">Current balance</span>
                    <strong class="mono tabular text-danger" style="font-weight:600;">₹{{ number_format($customerToSettle->credit_balance, 2) }}</strong>
                </div>
            </div>
            @endif
            <form wire:submit.prevent="settleCredit" style="display:grid;gap:0.75rem;">
                <div>
                    <label class="form-label">Settlement amount (₹)</label>
                    <input type="number" wire:model="settleAmount" step="0.01" min="0.01" max="{{ $customerToSettle ? $customerToSettle->credit_balance : 999999 }}" class="form-input mono" style="font-size:1.15rem;font-weight:600;text-align:center;">
                    @error('settleAmount') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div style="display:flex;gap:0.5rem;margin-top:0.5rem;">
                    <button type="button" wire:click="$set('settleCustomerId', null)" class="btn btn-ghost" style="flex:1;justify-content:center;">Cancel</button>
                    <button type="submit" class="btn btn-accent" style="flex:1.2;justify-content:center;">Confirm settlement</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    {{-- View Customer Info Modal --}}
    @if($viewingCustomerId)
    @php $customerToView = \App\Models\Customer::find($viewingCustomerId); @endphp
    <div class="modal-overlay">
        <div class="modal-box" style="max-width:480px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;border-bottom:1px solid var(--color-border);padding-bottom:0.625rem;">
                <h2 class="modal-title" style="margin:0;">Customer details</h2>
                <button type="button" wire:click="$set('viewingCustomerId', null)" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>
            @if($customerToView)
            <div style="display:grid;gap:0.75rem;font-size:0.85rem;">
                <div style="display:flex;align-items:center;gap:0.75rem;background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);">
                    @php
                        $nameParts = explode(' ', $customerToView->name ?? 'Customer');
                        $initials = strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts)-1] ?? '', 0, 1));
                    @endphp
                    <div class="mono" style="width:38px;height:38px;border-radius:6px;background:var(--color-surface);border:1px solid var(--color-border);display:flex;align-items:center;justify-content:center;font-weight:600;color:var(--color-text);font-size:0.9rem;">
                        {{ $initials }}
                    </div>
                    <div>
                        <div style="font-weight:600;font-size:0.95rem;color:var(--color-text);">{{ $customerToView->name }}</div>
                        <div class="mono" style="font-size:0.72rem;color:var(--color-muted);">Customer ID #{{ $customerToView->id }}</div>
                    </div>
                </div>

                <div class="form-grid-2" style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);gap:0.75rem;">
                    <div>
                        <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;display:block;margin-bottom:2px;">Phone number</span>
                        <span class="mono" style="font-weight:500;color:var(--color-text);">{{ $customerToView->phone ?: '—' }}</span>
                    </div>
                    <div>
                        <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;display:block;margin-bottom:2px;">Email address</span>
                        <span style="font-weight:500;color:var(--color-text);">{{ $customerToView->email ?: '—' }}</span>
                    </div>
                </div>

                <div class="form-grid-2" style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);gap:0.75rem;">
                    <div>
                        <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;display:block;margin-bottom:2px;">Outstanding credit</span>
                        <span class="mono tabular" style="font-weight:600;color:{{ $customerToView->credit_balance > 0 ? 'var(--color-danger)' : 'var(--color-success)' }};">
                            ₹{{ number_format($customerToView->credit_balance, 2) }}
                        </span>
                    </div>
                    <div>
                        <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;display:block;margin-bottom:2px;">Loyalty points</span>
                        <span class="mono tabular" style="font-weight:600;color:var(--color-accent-text);">{{ number_format($customerToView->loyalty_points, 2) }} pts</span>
                    </div>
                </div>

                <div style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);">
                    <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;display:block;margin-bottom:2px;">Address</span>
                    <span style="color:var(--color-text-secondary);line-height:1.4;">{{ $customerToView->address ?: 'No address specified' }}</span>
                </div>

                <div style="background:var(--color-surface2);padding:0.75rem;border-radius:6px;border:1px solid var(--color-border);">
                    <span style="color:var(--color-muted);font-size:0.72rem;font-weight:500;display:block;margin-bottom:2px;">Notes</span>
                    <span style="color:var(--color-text-secondary);line-height:1.4;">
                        {{ $customerToView->notes ?: 'No notes recorded' }}
                    </span>
                </div>
            </div>
            @endif
            <div style="display:flex;justify-content:flex-end;margin-top:1.125rem;border-top:1px solid var(--color-border);padding-top:0.75rem;gap:0.5rem;">
                <button type="button" wire:click="$set('viewingCustomerId', null)" class="btn btn-ghost btn-sm">Close</button>
                @if($customerToView)
                    <button type="button" wire:click="edit({{ $customerToView->id }})" wire:click.after="$set('viewingCustomerId', null)" class="btn btn-primary btn-sm">Edit account</button>
                @endif
            </div>
        </div>
    </div>
    @endif
</div>
