<div>
    <h1 style="position:absolute;margin:0"><x-screen-reader-text>Store management</x-screen-reader-text></h1>
    <x-slot name="title">Super Admin — Manage Stores</x-slot>

    {{-- Platform Metrics --}}
    <div class="card mb-4" style="padding:16px">
        @if($trainingStore)
            <strong>Training store #{{ $trainingStore->id }}</strong>
            <p>Training sales are excluded from platform sales volume.</p>
        @else
            <form method="post" action="{{ url('/superadmin/training-store') }}">
                @csrf
                <p>Create a persistent training store with sample sales and two private logins. Save the generated passwords when they appear.</p>
                <button class="btn btn-accent" type="submit">Create training store</button>
            </form>
        @endif
    </div>
    <div class="grid-3 mb-4">
        <div class="stat-card">
            <div class="stat-label">Registered stores</div>
            <div class="stat-value mono tabular" style="color:var(--color-accent-text);">{{ $totalStores }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Active stores</div>
            <div class="stat-value mono tabular text-success">{{ $activeStores }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Platform sales volume</div>
            <div class="stat-value mono tabular text-warning">₹{{ number_format($totalPlatformSales, 2) }}</div>
        </div>
    </div>

    @if (session()->has('status'))
        <div class="alert alert-success">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <div class="card w-full" style="padding:0;overflow:hidden;">
        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;padding:1rem;border-bottom:1px solid var(--color-border);">
            <div style="font-weight:600;font-size:0.9375rem;color:var(--color-text);">Latest registered stores</div>
            <a href="{{ route('superadmin.stores') }}" class="btn btn-accent btn-sm">
                View all stores &rarr;
            </a>
        </div>

        <div class="table-responsive">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Store details</th>
                        <th>Owner &amp; contact</th>
                        <th style="text-align:right;">Total sales</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stores as $store)
                    <tr>
                        <td class="mono" style="color:var(--color-muted);">#{{ $store->id }}</td>
                        <td>
                            <div style="font-weight:500;color:var(--color-text);">{{ $store->name }}</div>
                            <div style="font-size:0.75rem;color:var(--color-muted);">{{ $store->email }}</div>
                        </td>
                        <td>
                            <div style="font-weight:500;">{{ $store->owner_name }}</div>
                            <div class="mono" style="font-size:0.75rem;color:var(--color-muted);">{{ $store->phone }}</div>
                        </td>
                        <td class="mono tabular text-success" style="text-align:right;font-weight:600;">
                            ₹{{ number_format($store->total_sales, 2) }}
                        </td>
                        <td>
                            @if ($store->is_active)
                                <span class="badge badge-success">Active</span>
                            @else
                                <span class="badge badge-danger">Deactivated</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align:center;padding:2rem;color:var(--color-muted);">No stores registered yet</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
