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
            <h1 class="page-title">Sales report &amp; refunds</h1>
            <p class="page-subtitle">Revenue totals, tender breakdown, and refund control</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            <input type="date" wire:model.live="dateFrom" class="form-input mono" style="width:142px;">
            <span style="color:var(--color-muted);font-size:0.8125rem;">to</span>
            <input type="date" wire:model.live="dateTo" class="form-input mono" style="width:142px;">
            <button wire:click="export" class="btn btn-ghost">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Export CSV
            </button>
        </div>
    </div>

    {{-- Aggregates grid --}}
    <div class="grid-4" style="margin-bottom:1.25rem;">
        <div class="stat-card">
            <div class="stat-label">Total net revenue</div>
            <div class="stat-value mono tabular" style="color:var(--color-accent-text);">₹{{ number_format($totalRevenue, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Total tax collected</div>
            <div class="stat-value mono tabular text-success">₹{{ number_format($totalTax, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Discounts given</div>
            <div class="stat-value mono tabular text-warning">₹{{ number_format($totalDiscount, 2) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Refunded sales</div>
            <div class="stat-value mono tabular text-danger">{{ $totalRefunds }} / {{ $totalTransactions + $totalRefunds }}</div>
        </div>
    </div>

    <div class="grid-2" style="align-items:start;gap:1.25rem;margin-bottom:1.5rem;">
        {{-- Payment Methods Split --}}
        <div class="card">
            <h3 style="font-weight:600;font-size:0.9375rem;margin:0 0 0.75rem;color:var(--color-text);">Revenue by payment method</h3>
            @php
                $paySum = max(1, (float) ($paymentBreakdown->sum('total') ?? 1));
            @endphp
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Method</th>
                            <th style="text-align:right;">Bills</th>
                            <th style="text-align:right;">Total volume</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($paymentBreakdown as $pay)
                        @php
                            $payShare = round(((float) $pay->total / $paySum) * 100);
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:500;color:var(--color-text);">{{ ucfirst(str_replace('_', ' ', $pay->payment_method)) }}</div>
                                <div style="margin-top:4px;height:3px;width:100%;background:var(--color-surface2);border-radius:2px;overflow:hidden;">
                                    <div style="height:100%;width:{{ max(3, $payShare) }}%;background:var(--color-accent);"></div>
                                </div>
                            </td>
                            <td class="mono tabular" style="text-align:right;color:var(--color-text-secondary);">{{ $pay->count }}</td>
                            <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-accent-text);">₹{{ number_format($pay->total, 2) }}</td>
                        </tr>
                        @endforeach
                        @if($paymentBreakdown->isEmpty())
                        <tr>
                            <td colspan="3" style="text-align:center;color:var(--color-muted);padding:1rem;">No payments registered</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Top Selling Products --}}
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.75rem;">
                <h3 style="font-weight:600;font-size:0.9375rem;margin:0;color:var(--color-text);">Top selling products (Top 10)</h3>
                <a href="{{ route('admin.sales.top-products') }}" style="font-size:0.75rem;color:var(--color-accent-text);text-decoration:none;font-weight:500;">View all &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="text-align:right;">Qty sold</th>
                            <th style="text-align:right;">Total revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topProducts as $p)
                        <tr>
                            <td style="font-weight:500;color:var(--color-text);">{{ $p->name }}</td>
                            <td class="mono tabular" style="text-align:right;color:var(--color-text-secondary);">{{ number_format($p->qty_sold, 1) }} {{ $p->unit }}</td>
                            <td class="mono tabular text-success" style="text-align:right;font-weight:600;">₹{{ number_format($p->revenue, 2) }}</td>
                        </tr>
                        @endforeach
                        @if($topProducts->isEmpty())
                        <tr>
                            <td colspan="3" style="text-align:center;color:var(--color-muted);padding:1rem;">No products sold</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Detailed Transaction Log --}}
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="padding:1rem;border-bottom:1px solid var(--color-border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
            <h3 style="font-weight:600;font-size:0.9375rem;margin:0;color:var(--color-text);">Latest 10 transactions</h3>
            <div style="display:flex;gap:0.5rem;align-items:center;">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search receipt number" class="form-input mono" style="max-width:240px;">
                <a href="{{ route('admin.sales.transactions') }}" style="font-size:0.75rem;color:var(--color-accent-text);text-decoration:none;font-weight:500;white-space:nowrap;">View all log &rarr;</a>
            </div>
        </div>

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
                        <td class="mono" style="font-weight:600;color:var(--color-text);">{{ $s->receipt_number }}</td>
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
        <div style="padding:0.875rem 1rem;border-top:1px solid var(--color-border);text-align:center;">
            <a href="{{ route('admin.sales.transactions') }}" class="btn btn-ghost btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                View full transaction log
            </a>
        </div>
    </div>
</div>
