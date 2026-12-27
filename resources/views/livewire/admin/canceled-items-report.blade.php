<div>
    <style>
        .canceled-filters {
            display: flex;
            gap: 1rem;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .canceled-filter-item {
            flex: 1;
            min-width: 140px;
        }
        .canceled-filter-item.search {
            flex: 2;
            min-width: 220px;
        }
        .canceled-filter-input {
            width: 100% !important;
        }

        @media (max-width: 768px) {
            .canceled-filters {
                gap: 0.75rem;
            }
            .canceled-filter-item {
                min-width: 120px;
            }
            .canceled-filter-item.search {
                min-width: 100%;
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
            <h1 class="page-title">Canceled &amp; refunded items</h1>
            <p class="page-subtitle">Line items returned to stock through bill refunds</p>
        </div>
        <a href="{{ route('admin.sales') }}" class="btn btn-ghost btn-sm">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            Sales report
        </a>
    </div>

    {{-- Filters --}}
    <div class="card" style="margin-bottom:1.25rem;padding:1rem;">
        <div class="canceled-filters">
            <div class="canceled-filter-item search">
                <label class="form-label">Search product, SKU, or receipt no.</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Receipt no., product name, or SKU" class="form-input canceled-filter-input">
            </div>
            <div class="canceled-filter-item">
                <label class="form-label">Category</label>
                <select wire:model.live="categoryId" class="form-input canceled-filter-input" style="cursor:pointer;">
                    <option value="0">All categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="canceled-filter-item">
                <label class="form-label">Refunded by</label>
                <select wire:model.live="refundedById" class="form-input canceled-filter-input" style="cursor:pointer;">
                    <option value="0">All users</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="canceled-filter-item">
                <label class="form-label">From</label>
                <input type="date" wire:model.live="dateFrom" class="form-input mono canceled-filter-input">
            </div>
            <div class="canceled-filter-item">
                <label class="form-label">To</label>
                <input type="date" wire:model.live="dateTo" class="form-input mono canceled-filter-input">
            </div>
        </div>
    </div>

    {{-- Canceled Items Table --}}
    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-responsive">
            <table class="tbl" style="min-width:1000px;white-space:nowrap;">
                <thead>
                    <tr>
                        <th>Receipt no.</th>
                        <th>Product SKU</th>
                        <th>Product name</th>
                        <th style="text-align:right;">Canceled qty</th>
                        <th style="text-align:right;">Unit price</th>
                        <th style="text-align:right;">Canceled value</th>
                        <th>Refunded at</th>
                        <th>Refunded by</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($canceledItems as $ci)
                    <tr>
                        <td class="mono" style="font-weight:600;color:var(--color-text);">{{ $ci->receipt_number }}</td>
                        <td class="mono" style="font-size:0.78rem;color:var(--color-muted);">{{ $ci->product_sku }}</td>
                        <td style="font-weight:500;">{{ $ci->product_name }}</td>
                        <td class="mono tabular" style="text-align:right;font-weight:500;color:var(--color-accent-text);">
                            {{ number_format($ci->quantity, 1) }} {{ $ci->product_unit }}
                        </td>
                        <td class="mono tabular" style="text-align:right;">₹{{ number_format($ci->unit_price, 2) }}</td>
                        <td class="mono tabular" style="text-align:right;font-weight:600;color:var(--color-text);">₹{{ number_format($ci->total_price, 2) }}</td>
                        <td class="mono" style="font-size:0.75rem;color:var(--color-muted);">{{ $ci->refunded_at ? \Carbon\Carbon::parse($ci->refunded_at)->format('d M Y, h:i A') : '—' }}</td>
                        <td style="font-weight:500;">{{ $ci->refunded_by_name ?? '—' }}</td>
                    </tr>
                    @endforeach
                    @if($canceledItems->isEmpty())
                    <tr>
                        <td colspan="8" style="text-align:center;padding:2rem;color:var(--color-muted);">No canceled or refunded items found in this period</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
        @if($canceledItems->hasPages())
        <div style="padding:1rem;border-top:1px solid var(--color-border);">
            {{ $canceledItems->links() }}
        </div>
        @endif
    </div>
</div>
