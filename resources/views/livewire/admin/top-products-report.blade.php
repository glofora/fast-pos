<div>
    <style>
        .top-products-filters {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .top-products-filter-item {
            flex: 1;
            min-width: 160px;
        }
        .top-products-filter-item.search {
            flex: 2;
            min-width: 220px;
        }
        .top-products-filter-input {
            width: 100% !important;
        }
        .show-mobile-inline {
            display: none;
        }

        @media (max-width: 768px) {
            .top-products-filters {
                gap: 0.75rem;
            }
            .top-products-filter-item {
                min-width: 130px;
            }
            .top-products-filter-item.search {
                min-width: 100%;
            }
            .hide-mobile {
                display: none !important;
            }
            .show-mobile-inline {
                display: inline-block !important;
            }
        }
    </style>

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
            <h1 class="page-title">Top selling products</h1>
            <p class="page-subtitle">Ranked by units sold and net item revenue</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;">
            <a href="{{ route('admin.sales') }}" class="btn btn-ghost btn-sm">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                Sales report
            </a>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card" style="margin-bottom:1.25rem;padding:1rem;">
        <div class="top-products-filters">
            <div class="top-products-filter-item search">
                <label class="form-label">Search product or SKU</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Product name or SKU" class="form-input top-products-filter-input">
            </div>
            <div class="top-products-filter-item">
                <label class="form-label">Category</label>
                <select wire:model.live="categoryId" class="form-input top-products-filter-input" style="cursor:pointer;">
                    <option value="0">All categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="top-products-filter-item">
                <label class="form-label">From</label>
                <input type="date" wire:model.live="dateFrom" class="form-input mono top-products-filter-input">
            </div>
            <div class="top-products-filter-item">
                <label class="form-label">To</label>
                <input type="date" wire:model.live="dateTo" class="form-input mono top-products-filter-input">
            </div>
        </div>
    </div>

    {{-- Results Table --}}
    <div class="card" style="padding:0;overflow:hidden;">
        @php
            $rankOffset = ($topProducts->currentPage() - 1) * $topProducts->perPage();
            $pageMaxRev = max(1, (float) ($topProducts->max('revenue') ?? 1));
        @endphp
        <div class="table-responsive">
            <table class="tbl" style="min-width:800px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th style="width:68px;text-align:center;">Rank</th>
                        <th>Product</th>
                        <th class="hide-mobile">Category</th>
                        <th style="text-align:right;" class="hide-mobile">Stock</th>
                        <th style="text-align:right;">Qty sold</th>
                        <th style="text-align:right;" class="hide-mobile">Avg price</th>
                        <th style="text-align:right;width:150px;">Revenue</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topProducts as $index => $p)
                    @php
                        $rank = $rankOffset + $index + 1;
                        $revPct = min(100, max(3, round(((float) $p->revenue / $pageMaxRev) * 100)));
                    @endphp
                    <tr>
                        <td class="mono tabular" style="text-align:center;font-weight:600;">
                            @if($rank <= 3)
                                <span class="badge" style="background:var(--color-accent-soft);color:var(--color-accent-text);border:1px solid rgba(16,185,129,0.25);">#{{ str_pad($rank, 2, '0', STR_PAD_LEFT) }}</span>
                            @else
                                <span style="color:var(--color-muted);font-size:0.75rem;">#{{ str_pad($rank, 2, '0', STR_PAD_LEFT) }}</span>
                            @endif
                        </td>
                        <td>
                            <div style="font-weight:500;color:var(--color-text);">{{ $p->name }}</div>
                            <div class="mono" style="font-size:0.72rem;color:var(--color-muted);display:flex;flex-wrap:wrap;gap:0.3rem 0.5rem;align-items:center;margin-top:0.2rem;">
                                <span>SKU: {{ $p->sku }}</span>
                                <span class="show-mobile-inline badge" style="background:var(--color-surface2);color:var(--color-text-secondary);">
                                    {{ $p->category_name ?? 'Uncategorized' }}
                                </span>
                                <span class="show-mobile-inline">
                                    @if($p->stock <= 0)
                                        <span class="text-danger" style="font-weight:600;">Out of stock</span>
                                    @elseif($p->stock <= 5)
                                        <span class="text-warning" style="font-weight:600;">Low: {{ $p->stock }}</span>
                                    @else
                                        <span class="text-success" style="font-weight:500;">Stock: {{ $p->stock }} {{ $p->unit }}</span>
                                    @endif
                                </span>
                            </div>
                        </td>
                        <td class="hide-mobile">
                            <span class="badge" style="background:var(--color-surface2);color:var(--color-text-secondary);border:1px solid var(--color-border);">
                                {{ $p->category_name ?? 'Uncategorized' }}
                            </span>
                        </td>
                        <td style="text-align:right;" class="hide-mobile mono tabular">
                            @if($p->stock <= 0)
                                <span class="text-danger" style="font-weight:600;">Out of stock</span>
                            @elseif($p->stock <= 5)
                                <span class="text-warning" style="font-weight:600;">Low ({{ $p->stock }})</span>
                            @else
                                <span class="text-success" style="font-weight:500;">{{ $p->stock }} {{ $p->unit }}</span>
                            @endif
                        </td>
                        <td class="mono tabular" style="text-align:right;font-weight:500;">{{ number_format($p->qty_sold, 1) }} {{ $p->unit }}</td>
                        <td class="mono tabular hide-mobile" style="text-align:right;color:var(--color-text-secondary);">₹{{ number_format($p->avg_price, 2) }}</td>
                        <td class="mono tabular" style="text-align:right;">
                            <div style="font-weight:600;color:var(--color-accent-text);">₹{{ number_format($p->revenue, 2) }}</div>
                            <div style="margin-top:4px;height:3px;width:100%;background:var(--color-surface2);border-radius:2px;overflow:hidden;">
                                <div style="height:100%;width:{{ $revPct }}%;background:var(--color-accent);"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if($topProducts->isEmpty())
                    <tr>
                        <td colspan="7" style="text-align:center;padding:2.5rem;color:var(--color-muted);">No products found matching these filters</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($topProducts->hasPages())
        <div style="padding:1rem;border-top:1px solid var(--color-border);">
            {{ $topProducts->links() }}
        </div>
        @endif
    </div>
</div>
