<div>
    <x-slot name="title">Purchase Management</x-slot>

    @if (session('success'))
    <div class="alert alert-success">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    {{-- Top Title & Create Purchase Button --}}
    <div class="page-header">
        <div>
            <h1 class="page-title">Purchases &amp; stock intake</h1>
            <p class="page-subtitle">Inbound inventory receipts, unit cost updates, and supplier remarks</p>
        </div>
        <button wire:click="openCreateModal" class="btn btn-accent">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add purchase
        </button>
    </div>

    {{-- Control Panel with Filters --}}
    <div style="display:flex;gap:0.75rem;flex-wrap:wrap;margin-bottom:1.25rem;align-items:center;">
        <div style="flex:1;min-width:260px;">
            <input type="text"
                   wire:model.live.debounce.300ms="search"
                   placeholder="Search by product name"
                   class="form-input">
        </div>

        <div style="width:220px;">
            <select wire:model.live="filterProduct" class="form-input" style="cursor:pointer;">
                <option value="0">All products</option>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Movements Table --}}
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl" style="min-width:900px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Date &amp; time</th>
                        <th>Product</th>
                        <th style="text-align:right;">Qty received</th>
                        <th style="text-align:right;">Unit cost</th>
                        <th>Logged by</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td class="mono" style="font-size:0.75rem;color:var(--color-muted);">
                                {{ $m->created_at->format('d M Y, h:i A') }}
                            </td>
                            <td>
                                <div style="font-weight:500;color:var(--color-text);">
                                    {{ $m->product->name ?? 'Deleted Product' }}
                                </div>
                                <div class="mono" style="font-size:0.72rem;color:var(--color-muted);">
                                    SKU: {{ $m->product->sku ?? '—' }}
                                </div>
                            </td>
                            <td class="mono tabular" style="text-align:right;">
                                <span class="text-success" style="font-weight:600;">
                                    +{{ number_format((float) $m->quantity_delta) }} {{ $m->product->baseUnit->short_name ?? 'units' }}
                                </span>
                                <div style="font-size:0.72rem;color:var(--color-muted);">
                                    Bal: {{ number_format((float) $m->balance_after) }} {{ $m->product->baseUnit->short_name ?? '' }}
                                </div>
                            </td>
                            <td class="mono tabular" style="text-align:right;font-weight:500;">
                                ₹{{ number_format((float) ($m->product->cost_price ?? 0), 2) }}
                            </td>
                            <td style="font-size:0.8125rem;color:var(--color-text-secondary);">
                                {{ $m->user->name ?? '—' }}
                            </td>
                            <td style="font-size:0.8125rem;color:var(--color-muted);max-width:260px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                {{ $m->note ?? 'Stock purchased' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2.5rem;color:var(--color-muted);">
                                No purchases recorded matching these filters
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($movements->hasPages())
            <div style="padding:1rem;border-top:1px solid var(--color-border);">
                {{ $movements->links() }}
            </div>
        @endif
    </div>

    {{-- Create Purchase Modal --}}
    @if ($showModal)
        <div class="modal-overlay" style="z-index:100;">
            <div class="modal-box" style="max-width:480px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;padding-bottom:0.625rem;border-bottom:1px solid var(--color-border);">
                    <h2 style="font-size:1.05rem;font-weight:600;margin:0;color:var(--color-text);">
                        Add stock intake
                    </h2>
                    <button wire:click="$set('showModal', false)" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="addPurchase" style="display:grid;gap:0.875rem;">
                    <div>
                        <label class="form-label">Product</label>
                        <select wire:model.live="productId" class="form-input" required>
                            <option value="0">Select a product</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">
                                    {{ $p->name }} (Stock: {{ $p->stock_balance }} {{ $p->baseUnit->short_name ?? '' }})
                                </option>
                            @endforeach
                        </select>
                        @error('productId') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Purchase unit</label>
                        <select wire:model.live="unitId" class="form-input" required>
                            <option value="0">Select unit</option>
                            @foreach ($this->allowedUnits as $u)
                                <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->short_name }})</option>
                            @endforeach
                        </select>
                        @error('unitId') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Quantity received</label>
                        <input type="number" wire:model="quantity" step="0.01" min="0.01" class="form-input mono" placeholder="0.00" required>
                        @error('quantity') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Updated cost price (₹)</label>
                        <input type="number" wire:model="newCostPrice" step="0.01" min="0" class="form-input mono" placeholder="0.00" required>
                        @error('newCostPrice') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="form-label">Supplier / intake note</label>
                        <input type="text" wire:model="note" class="form-input" placeholder="Supplier invoice or batch note">
                        @error('note') <div class="form-error">{{ $message }}</div> @enderror
                    </div>

                    <div style="display:flex;gap:0.75rem;margin-top:0.5rem;">
                        <button type="button" wire:click="$set('showModal', false)" class="btn btn-ghost" style="flex:1;justify-content:center;">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-accent" style="flex:1;justify-content:center;">
                            Save purchase
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
