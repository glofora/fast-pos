<div>
    <div class="page-header">
        <div>
            <h1 class="page-title">Reporting dashboard</h1>
            <p class="page-subtitle">Store sales velocity, low-stock alerts, and recent shift drawers</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            <input type="date" wire:model.live="dateFrom" class="form-input mono" style="width:142px;">
            <span style="color:var(--color-muted);font-size:0.8125rem;">to</span>
            <input type="date" wire:model.live="dateTo" class="form-input mono" style="width:142px;">
        </div>
    </div>

    {{-- Metric Cards --}}
    <div class="grid-4" style="margin-bottom:1.25rem;">
        <div class="stat-card">
            <div class="stat-label">Total revenue</div>
            <div class="stat-value mono tabular" style="color:var(--color-accent-text);">₹{{ number_format($totalRevenue, 0) }}</div>
            <div class="stat-meta">Selected date range</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Gross profit</div>
            <div class="stat-value mono tabular text-success">₹{{ number_format($grossProfit, 0) }}</div>
            <div class="stat-meta">Before operating expenses</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Transactions</div>
            <div class="stat-value mono tabular">{{ number_format($totalTransactions) }}</div>
            <div class="stat-meta">Completed bills</div>
        </div>
        <div class="stat-card" style="border-color:{{ $lowStockProducts->count() > 0 ? 'rgba(239,68,68,0.45)' : 'var(--color-border)' }};">
            <div class="stat-label">Low stock items</div>
            <div class="stat-value mono tabular {{ $lowStockProducts->count() > 0 ? 'text-danger' : 'text-success' }}">{{ $lowStockProducts->count() }}</div>
            <div class="stat-meta">{{ $lowStockProducts->count() > 0 ? 'Needs reorder check' : 'Stock levels healthy' }}</div>
        </div>
    </div>

    <div class="grid-2" style="align-items:start;gap:1.25rem;">
        {{-- Left Column: Top Selling Products --}}
        <div class="card" style="padding:1rem;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:0.875rem;">
                <h3 style="font-weight:600;font-size:0.9375rem;margin:0;color:var(--color-text);">Top selling products</h3>
                <a href="{{ route('admin.sales.top-products') }}" style="font-size:0.75rem;color:var(--color-accent-text);text-decoration:none;font-weight:500;">View all &rarr;</a>
            </div>
            @php
                $maxTopRev = max(1, (float) ($topProducts->max('revenue') ?? 1));
            @endphp
            <div class="table-responsive">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="text-align:right;">Qty sold</th>
                            <th style="text-align:right;width:130px;">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topProducts as $p)
                        @php
                            $barPct = min(100, max(3, round(((float) $p->revenue / $maxTopRev) * 100)));
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:500;color:var(--color-text);">{{ $p->name }}</div>
                                <div style="margin-top:4px;height:3px;width:100%;background:var(--color-surface2);border-radius:2px;overflow:hidden;">
                                    <div style="height:100%;width:{{ $barPct }}%;background:var(--color-accent);"></div>
                                </div>
                            </td>
                            <td class="mono tabular" style="text-align:right;color:var(--color-text-secondary);">{{ number_format($p->qty_sold, 1) }} {{ $p->unit }}</td>
                            <td class="mono tabular text-success" style="text-align:right;font-weight:600;">₹{{ number_format($p->revenue, 2) }}</td>
                        </tr>
                        @endforeach
                        @if($topProducts->isEmpty())
                        <tr>
                            <td colspan="3" style="text-align:center;color:var(--color-muted);padding:1.5rem;">No products sold in this range</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Right Column: Low Stock Alerts + Shift Audit Log --}}
        <div style="display:grid;gap:1.25rem;">
            @if($lowStockProducts->count() > 0)
            <div class="card" style="padding:1rem;">
                <h3 style="font-weight:600;font-size:0.9375rem;margin-bottom:0.75rem;color:var(--color-danger);margin-top:0;">Low stock alerts</h3>
                @foreach($lowStockProducts as $p)
                <div style="display:flex;justify-content:space-between;align-items:center;padding:0.5rem 0;border-bottom:1px solid var(--color-border);">
                    <div>
                        <div style="font-weight:500;font-size:0.875rem;color:var(--color-text);">{{ $p->name }}</div>
                        <div class="mono" style="font-size:0.72rem;color:var(--color-muted);">{{ $p->category->name ?? 'General' }} / {{ $p->sku }}</div>
                    </div>
                    <span class="mono tabular" style="color:var(--color-danger);font-weight:600;font-size:0.8125rem;">{{ $p->stock_balance }} {{ $p->unit }}</span>
                </div>
                @endforeach
            </div>
            @endif

            {{-- Shift Audit Log --}}
            <div class="card" style="padding:0;overflow:hidden;">
                <div style="display:flex;justify-content:space-between;align-items:center;padding:0.85rem 1rem;border-bottom:1px solid var(--color-border);">
                    <span style="font-weight:600;font-size:0.9375rem;color:var(--color-text);">Recent shifts</span>
                    <a href="{{ route('admin.shifts') }}" style="font-size:0.75rem;color:var(--color-accent-text);text-decoration:none;font-weight:500;">View all &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Cashier</th>
                                <th style="text-align:right;">Sales</th>
                                <th style="text-align:right;">Discrepancy</th>
                                <th style="text-align:center;">Status</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentShifts as $s)
                            @php
                                $disc = (float) ($s->cash_discrepancy ?? 0);
                                $isBal = $s->cash_discrepancy === null || $disc == 0.00;
                                $isSh = $disc < 0;
                            @endphp
                            <tr>
                                <td class="mono" style="color:var(--color-muted);font-size:0.75rem;">{{ $s->opened_at->format('d M Y') }}</td>
                                <td style="font-weight:500;color:var(--color-text);">{{ $s->user->name ?? '—' }}</td>
                                <td class="mono tabular" style="font-weight:500;color:var(--color-text-secondary);text-align:right;">₹{{ number_format($s->cash_sales + $s->digital_sales, 0) }}</td>
                                <td class="mono tabular" style="font-weight:500;text-align:right;color:{{ $isBal ? 'var(--color-muted)' : ($isSh ? 'var(--color-danger)' : 'var(--color-success)') }};">
                                    @if($isBal)
                                        —
                                    @elseif($isSh)
                                        ₹{{ number_format($disc, 2) }}
                                    @else
                                        +₹{{ number_format($disc, 2) }}
                                    @endif
                                </td>
                                <td style="text-align:center;">
                                    @if($s->status === 'open')
                                    <span class="badge badge-success"><span class="till-dot"></span>Open</span>
                                    @else
                                    <span class="badge" style="background:var(--color-surface2);color:var(--color-muted);">Closed</span>
                                    @endif
                                </td>
                                <td style="text-align:right;">
                                    <a href="{{ route('admin.shifts') }}?search={{ urlencode($s->user->name ?? '') }}"
                                       style="font-size:0.75rem;color:var(--color-accent-text);text-decoration:none;font-weight:500;">
                                        Details &rarr;
                                    </a>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" style="text-align:center;color:var(--color-muted);padding:1.5rem;">No recent shifts found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
