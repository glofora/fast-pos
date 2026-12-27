<div>
    <x-slot name="title">Profit &amp; Loss Report</x-slot>

    @if (session('success'))
    <div class="alert alert-success" style="margin-bottom:1.25rem;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
        <span>{{ session('success') }}</span>
    </div>
    @endif
    @if (session('error'))
    <div class="alert alert-error" style="margin-bottom:1.25rem;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    <div class="page-header">
        <div>
            <h1 class="page-title">Profit &amp; loss report</h1>
            <p class="page-subtitle">Sales revenue, cost of goods sold, and purchase outlays</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-wrap:wrap;">
            <input type="date" wire:model.live="dateFrom" class="form-input mono" style="width:142px;">
            <span style="color:var(--color-muted);font-size:0.8125rem;">to</span>
            <input type="date" wire:model.live="dateTo" class="form-input mono" style="width:142px;">
        </div>
    </div>

    {{-- Financial Stats Cards --}}
    <div class="grid-4" style="margin-bottom:1.5rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));">
        <div class="stat-card">
            <div class="stat-label">Gross sales revenue</div>
            <div class="stat-value mono tabular" style="color:var(--color-text);">₹{{ number_format($grossRevenue, 2) }}</div>
            <div class="stat-meta mono">{{ $totalSalesCount }} bills (incl. ₹{{ number_format($taxCollected, 2) }} tax)</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Cost of goods sold</div>
            <div class="stat-value mono tabular text-danger">₹{{ number_format($cogs, 2) }}</div>
            <div class="stat-meta">Base cost of inventory sold</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Stock purchase outlays</div>
            <div class="stat-value mono tabular text-warning">₹{{ number_format($purchases, 2) }}</div>
            <div class="stat-meta">New stock purchased in range</div>
        </div>

        @php
            $isProfitable = $netProfit >= 0;
        @endphp
        <div class="stat-card" style="border-color:{{ $isProfitable ? 'rgba(16,185,129,0.35)' : 'rgba(239,68,68,0.4)' }};">
            <div class="stat-label">Net profit / loss</div>
            <div class="stat-value mono tabular" style="color:{{ $isProfitable ? 'var(--color-success)' : 'var(--color-danger)' }};">
                {{ $isProfitable ? '₹' . number_format($netProfit, 2) : '-₹' . number_format(abs($netProfit), 2) }}
            </div>
            <div class="stat-meta mono">Gross profit ₹{{ number_format($grossProfit, 2) }} &minus; purchases</div>
        </div>
    </div>

    {{-- Product Performance Breakdown Directory --}}
    <div class="card" style="padding:0;overflow:hidden;margin-bottom:2rem;">
        <div style="padding:0.875rem 1rem;border-bottom:1px solid var(--color-border);">
            <h2 style="font-size:0.9375rem;font-weight:600;margin:0;color:var(--color-text);">Itemized financial breakdown</h2>
        </div>
        <div class="table-responsive">
            <table class="tbl" style="min-width:900px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th style="text-align:right;">Qty sold</th>
                        <th style="text-align:right;">Sales revenue</th>
                        <th style="text-align:right;">COGS (base cost)</th>
                        <th style="text-align:right;">Gross profit</th>
                        <th style="text-align:right;">Qty purchased</th>
                        <th style="text-align:right;">Purchase spend</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productBreakdowns as $row)
                        <tr>
                            <td>
                                <div style="font-weight:500;color:var(--color-text);">{{ $row['name'] }}</div>
                                <div class="mono" style="font-size:0.72rem;color:var(--color-muted);">SKU: {{ $row['sku'] }}</div>
                            </td>
                            <td class="mono tabular" style="text-align:right;color:var(--color-text-secondary);">
                                {{ number_format($row['qty_sold'], 2) }} {{ $row['unit'] }}
                            </td>
                            <td class="mono tabular" style="text-align:right;font-weight:500;">
                                ₹{{ number_format($row['revenue'], 2) }}
                            </td>
                            <td class="mono tabular text-danger" style="text-align:right;">
                                ₹{{ number_format($row['cogs'], 2) }}
                            </td>
                            <td class="mono tabular" style="text-align:right;font-weight:600;color:{{ $row['profit'] >= 0 ? 'var(--color-success)' : 'var(--color-danger)' }};">
                                ₹{{ number_format($row['profit'], 2) }}
                            </td>
                            <td class="mono tabular" style="text-align:right;color:var(--color-text-secondary);">
                                {{ number_format($row['purchase_qty'], 2) }} {{ $row['unit'] }}
                            </td>
                            <td class="mono tabular text-warning" style="text-align:right;font-weight:500;">
                                ₹{{ number_format($row['purchase_value'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center;padding:2.5rem;color:var(--color-muted);">
                                No product sales or purchases recorded within this date range
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
