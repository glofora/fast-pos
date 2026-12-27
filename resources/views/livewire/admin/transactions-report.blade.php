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
            <h1 class="page-title">Transaction log</h1>
            <p class="page-subtitle">Full bill history with tax breakdown, tender details, and refunds</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            <button wire:click="export" class="btn btn-ghost btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </button>
            <a href="{{ route('admin.sales') }}" class="btn btn-primary btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Sales report
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card" style="margin-bottom:1.25rem;padding:1rem;">
        <div style="display:flex;gap:1rem;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <label class="form-label">Search receipt, customer, or cashier</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Receipt no., customer, or cashier" class="form-input">
            </div>
            <div>
                <label class="form-label">Payment method</label>
                <select wire:model.live="paymentMethod" class="form-input" style="width:150px;">
                    <option value="">All methods</option>
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="upi">UPI</option>
                    <option value="split">Split</option>
                    <option value="on_account">On Account</option>
                </select>
            </div>
            <div>
                <label class="form-label">Status</label>
                <select wire:model.live="status" class="form-input" style="width:140px;">
                    <option value="">All statuses</option>
                    <option value="paid">Paid</option>
                    <option value="refunded">Refunded</option>
                </select>
            </div>
            <div>
                <label class="form-label">From</label>
                <input type="date" wire:model.live="dateFrom" class="form-input mono" style="width:142px;">
            </div>
            <div>
                <label class="form-label">To</label>
                <input type="date" wire:model.live="dateTo" class="form-input mono" style="width:142px;">
            </div>
        </div>
    </div>

    {{-- Detailed Transaction Log Table --}}
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl" style="min-width:1000px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Receipt no.</th>
                        <th>Date / time</th>
                        <th>Cashier</th>
                        <th>Customer</th>
                        <th style="text-align:right;">Subtotal</th>
                        <th style="text-align:right;">Discount</th>
                        <th style="text-align:right;">Tax</th>
                        <th style="text-align:right;">Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sales as $s)
                    <tr style="{{ $s->is_refunded ? 'text-decoration:line-through;opacity:0.55;' : '' }}">
                        <td class="mono" style="font-weight:600;">
                            <button type="button" wire:click="showSaleDetails({{ $s->id }})"
                                class="mono"
                                style="background:none;border:none;color:var(--color-accent-text);text-decoration:underline;cursor:pointer;font-weight:600;padding:0;font-size:0.8125rem;">
                                {{ $s->receipt_number }}
                            </button>
                        </td>
                        <td class="mono" style="font-size:0.75rem;color:var(--color-muted);">{{ $s->paid_at->format('d M Y, h:i A') }}</td>
                        <td>{{ $s->user->name ?? '—' }}</td>
                        <td>{{ $s->customer->name ?? 'Walk-in' }}</td>
                        <td class="mono tabular" style="text-align:right;">₹{{ number_format($s->total_amount - $s->tax_amount + $s->discount_amount, 2) }}</td>
                        <td class="mono tabular text-danger" style="text-align:right;">₹{{ number_format($s->discount_amount, 2) }}</td>
                        <td class="mono tabular text-success" style="text-align:right;">₹{{ number_format($s->tax_amount, 2) }}</td>
                        <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-accent-text);">₹{{ number_format($s->total_amount, 2) }}</td>
                        <td class="mono" style="font-size:0.75rem;font-weight:500;">{{ ucfirst(str_replace('_', ' ', $s->payment_method)) }}</td>
                        <td>
                            @if($s->is_refunded)
                            <span class="badge badge-danger">Refunded</span>
                            @else
                            <span class="badge badge-success">Paid</span>
                            @endif
                        </td>
                        <td>
                            @if(!$s->is_refunded)
                            <button wire:click="refund({{ $s->id }})" wire:confirm="Are you sure you want to refund this sale and return items to stock?" class="btn btn-danger btn-sm">Refund</button>
                            @else
                            <span style="color:var(--color-muted);font-size:0.75rem;">Refunded by {{ $s->refundedBy->name ?? '—' }}</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                    @if($sales->isEmpty())
                    <tr>
                        <td colspan="11" style="text-align:center;padding:2rem;color:var(--color-muted);">No sales found</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($sales->hasPages())
        <div style="padding:1rem;border-top:1px solid var(--color-border);">
            {{ $sales->links() }}
        </div>
        @endif
    </div>

    {{-- Receipt Detail Modal --}}
    @if($selectedSale)
    <div class="modal-overlay" style="z-index:100;">
        <div class="modal-box" style="max-width:650px;display:flex;flex-direction:column;max-height:90vh;padding:0;overflow:hidden;">
            {{-- Modal Header --}}
            <div style="padding:1rem 1.25rem;border-bottom:1px solid var(--color-border);display:flex;justify-content:space-between;align-items:center;background:var(--color-surface2);">
                <h3 style="font-weight:600;font-size:1rem;margin:0;color:var(--color-text);display:flex;align-items:center;gap:0.5rem;">
                    <span>Invoice details</span>
                    <span class="badge mono" style="background:var(--color-surface);color:var(--color-text);border:1px solid var(--color-border);font-size:0.75rem;">
                        {{ $selectedSale->receipt_number }}
                    </span>
                </h3>
                <button type="button" wire:click="closeSaleDetails" style="background:none;border:none;color:var(--color-muted);cursor:pointer;padding:4px;display:flex;align-items:center;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            {{-- Modal Content --}}
            <div style="padding:1.25rem;overflow-y:auto;flex:1;display:grid;gap:1.125rem;font-size:0.85rem;">
                {{-- Metadata Grid --}}
                <div class="form-grid-2" style="background:var(--color-surface2);padding:0.875rem;border-radius:6px;border:1px solid var(--color-border);">
                    <div>
                        <span style="color:var(--color-muted);font-weight:500;display:block;font-size:0.72rem;margin-bottom:2px;">Date / time</span>
                        <span class="mono" style="font-weight:500;color:var(--color-text);font-size:0.8125rem;">{{ $selectedSale->paid_at->format('d M Y, h:i A') }}</span>
                    </div>
                    <div>
                        <span style="color:var(--color-muted);font-weight:500;display:block;font-size:0.72rem;margin-bottom:2px;">Cashier</span>
                        <span style="font-weight:500;color:var(--color-text);">{{ $selectedSale->user->name ?? 'System' }}</span>
                    </div>
                    <div>
                        <span style="color:var(--color-muted);font-weight:500;display:block;font-size:0.72rem;margin-bottom:2px;">Customer</span>
                        <span style="font-weight:500;color:var(--color-text);">{{ $selectedSale->customer->name ?? 'Walk-in Customer' }}</span>
                    </div>
                    <div>
                        <span style="color:var(--color-muted);font-weight:500;display:block;font-size:0.72rem;margin-bottom:2px;">Status</span>
                        @if($selectedSale->is_refunded)
                            <span class="badge badge-danger">Refunded (by {{ $selectedSale->refundedBy->name ?? 'Admin' }})</span>
                        @else
                            <span class="badge badge-success">Paid</span>
                        @endif
                    </div>
                </div>

                {{-- Items Table --}}
                <div>
                    <h4 style="font-weight:600;color:var(--color-text-secondary);margin:0 0 0.5rem;font-size:0.8125rem;">Line items</h4>
                    <div class="table-responsive" style="border:1px solid var(--color-border);border-radius:6px;overflow:hidden;">
                        <table class="tbl" style="min-width:540px;white-space:nowrap;">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th style="text-align:right;">Qty</th>
                                    <th style="text-align:right;">Price</th>
                                    <th style="text-align:right;">Disc</th>
                                    <th style="text-align:right;">GST</th>
                                    <th style="text-align:right;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($selectedSale->items as $item)
                                <tr>
                                    <td>
                                        <div style="font-weight:500;color:var(--color-text);">{{ $item->product->name ?? 'Deleted Product' }}</div>
                                        <div class="mono" style="font-size:0.7rem;color:var(--color-muted);">SKU: {{ $item->product->sku ?? '—' }}</div>
                                    </td>
                                    <td class="mono tabular" style="text-align:right;font-weight:500;">
                                        {{ number_format($item->quantity, 1) }} {{ $item->product->unit ?? '' }}
                                    </td>
                                    <td class="mono tabular" style="text-align:right;color:var(--color-text-secondary);">₹{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="mono tabular text-danger" style="text-align:right;">
                                        {{ $item->discount_amount > 0 ? '₹'.number_format($item->discount_amount, 2) : '—' }}
                                    </td>
                                    <td class="mono tabular text-success" style="text-align:right;font-size:0.75rem;">
                                        {{ $item->tax_rate > 0 ? $item->tax_rate.'% (₹'.number_format($item->tax_amount, 2).')' : 'Exempt' }}
                                    </td>
                                    <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-accent-text);">
                                        ₹{{ number_format($item->total_price, 2) }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Invoice Summary Breakdown --}}
                <div style="margin-left:auto;width:100%;max-width:320px;display:grid;gap:0.35rem;font-size:0.8125rem;border-top:1px solid var(--color-border);padding-top:0.75rem;">
                    <div style="display:flex;justify-content:space-between;color:var(--color-muted);">
                        <span>Subtotal (excl. tax)</span>
                        <span class="mono tabular">₹{{ number_format($selectedSale->total_amount - $selectedSale->tax_amount + $selectedSale->discount_amount, 2) }}</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;color:var(--color-muted);">
                        <span>GST collected</span>
                        <span class="mono tabular text-success">₹{{ number_format($selectedSale->tax_amount, 2) }}</span>
                    </div>
                    @if($selectedSale->discount_amount > 0)
                    <div style="display:flex;justify-content:space-between;color:var(--color-danger);">
                        <span>Bill discount</span>
                        <span class="mono tabular">&minus;₹{{ number_format($selectedSale->discount_amount, 2) }}</span>
                    </div>
                    @endif
                    <div style="display:flex;justify-content:space-between;font-weight:600;font-size:1rem;border-top:1px solid var(--color-border);padding-top:0.4rem;color:var(--color-text);">
                        <span>Total paid</span>
                        <span class="mono tabular" style="color:var(--color-accent-text);">₹{{ number_format($selectedSale->total_amount, 2) }}</span>
                    </div>
                </div>

                {{-- Payment Details --}}
                <div style="background:var(--color-surface2);padding:0.75rem 1rem;border-radius:6px;border:1px solid var(--color-border);display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <span style="color:var(--color-muted);font-weight:500;display:block;font-size:0.72rem;">Payment method</span>
                        <span class="mono" style="font-weight:600;color:var(--color-text);font-size:0.85rem;">
                            {{ ucfirst(str_replace('_', ' ', $selectedSale->payment_method)) }}
                        </span>
                    </div>
                    <div style="text-align:right;">
                        @if($selectedSale->payment_method === 'cash')
                            <span class="mono" style="color:var(--color-muted);font-size:0.75rem;">Cash tendered: ₹{{ number_format($selectedSale->cash_tendered, 2) }}</span>
                            <div class="mono text-success" style="font-weight:600;font-size:0.8125rem;">Change: ₹{{ number_format($selectedSale->change_given, 2) }}</div>
                        @elseif($selectedSale->payment_method === 'split')
                            <span class="mono" style="color:var(--color-muted);font-size:0.75rem;">Cash: ₹{{ number_format($selectedSale->split_cash, 2) }} | Digital: ₹{{ number_format($selectedSale->split_digital, 2) }}</span>
                        @elseif($selectedSale->payment_method === 'on_account')
                            <span class="text-warning" style="font-weight:500;font-size:0.78rem;">Debited to customer khata</span>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Modal Footer --}}
            <div style="padding:0.875rem 1.25rem;border-top:1px solid var(--color-border);display:flex;justify-content:space-between;align-items:center;background:var(--color-surface2);">
                <div>
                    @if(!$selectedSale->is_refunded)
                    <button type="button" wire:click="refund({{ $selectedSale->id }})" wire:confirm="Are you sure you want to refund this sale and return items to stock?" class="btn btn-danger btn-sm">
                        Refund sale
                    </button>
                    @endif
                </div>
                <button type="button" wire:click="closeSaleDetails" class="btn btn-ghost btn-sm">Close</button>
            </div>
        </div>
    </div>
    @endif
</div>
