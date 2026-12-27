<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt {{ $sale->receipt_number }} — {{ $settings->shop_name ?? 'FastPOS' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --font-sans: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);

            --backdrop-bg: #141415;
            --card-bg: #fdfbf7;
            --surface-sub: #f4f1ea;
            --text-dark: #1f1b16;
            --text-secondary: #5e554a;
            --text-muted: #7b7266;
            --accent: #047857;
            --accent-soft: rgba(4, 120, 87, 0.08);
            --border-color: rgba(31, 27, 22, 0.12);
            --dashed-color: rgba(31, 27, 22, 0.22);
            --danger: #dc2626;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--font-sans);
            background: var(--backdrop-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding: 0 0 32px;
            color: #ededed;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .wrapper {
            margin-top: 32px;
            padding-inline: 16px;
            width: 100%;
            max-width: 440px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        /* Paper receipt card */
        .receipt-card {
            background-color: var(--card-bg);
            color: var(--text-dark);
            border-radius: 12px;
            padding: 28px 24px 32px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.36);
            position: relative;
            overflow: hidden;
            font-variant-numeric: tabular-nums;
        }

        .receipt-card::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 8px;
            background-image:
                linear-gradient(-45deg, var(--backdrop-bg) 4px, transparent 0),
                linear-gradient(45deg, var(--backdrop-bg) 4px, transparent 0);
            background-size: 8px 8px;
            background-position: left bottom;
        }

        .header {
            text-align: center;
            border-bottom: 1px dashed var(--dashed-color);
            padding-bottom: 16px;
            margin-bottom: 16px;
        }

        .shop-name {
            font-size: 20px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--text-dark);
            margin-bottom: 4px;
        }

        .shop-info {
            font-size: 12px;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .gstin-label {
            font-family: var(--font-mono);
            font-size: 12px;
            font-weight: 500;
            color: var(--accent);
            margin-top: 6px;
            display: inline-block;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px 16px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .details-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .details-label {
            font-size: 11px;
            font-weight: 500;
            color: var(--text-muted);
        }

        .details-value {
            font-weight: 500;
            color: var(--text-dark);
            font-family: var(--font-mono);
            font-size: 12px;
        }

        .details-full { grid-column: span 2; }

        .status-tag {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            font-family: var(--font-sans);
            font-size: 12px;
        }
        .status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .items-list { margin-bottom: 20px; }

        .items-header {
            display: flex;
            justify-content: space-between;
            font-weight: 500;
            font-size: 12px;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 8px;
            margin-bottom: 8px;
        }

        .item-row {
            padding: 8px 0;
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
        }
        .item-row:last-child { border-bottom: none; }

        .item-main {
            display: flex;
            justify-content: space-between;
            font-weight: 500;
            color: var(--text-dark);
            margin-bottom: 2px;
        }

        .item-name { flex: 1; padding-right: 8px; }

        .item-qty-cell {
            width: 76px;
            text-align: right;
            font-family: var(--font-mono);
            font-size: 12px;
            color: var(--text-secondary);
        }

        .item-total-cell {
            width: 88px;
            text-align: right;
            font-family: var(--font-mono);
            font-size: 12px;
            font-weight: 500;
        }

        .item-details {
            display: flex;
            justify-content: flex-start;
            gap: 8px;
            font-size: 11px;
            font-family: var(--font-mono);
            color: var(--text-muted);
        }

        .summary-block {
            border-top: 1px dashed var(--dashed-color);
            padding-top: 14px;
            margin-bottom: 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 13px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            color: var(--text-secondary);
            font-weight: 400;
        }
        .summary-row .num {
            font-family: var(--font-mono);
            font-weight: 500;
            color: var(--text-dark);
        }

        .summary-total {
            border-top: 1px solid var(--border-color);
            padding-top: 10px;
            margin-top: 4px;
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
        }

        .summary-total .value {
            color: var(--accent);
            font-family: var(--font-mono);
            font-weight: 600;
        }

        .payment-block {
            background-color: var(--surface-sub);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 16px;
            font-size: 12px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .payment-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
            color: var(--text-dark);
        }

        .payment-row .label { color: var(--text-secondary); font-weight: 400; }

        .payment-method-badge {
            font-family: var(--font-mono);
            font-weight: 500;
            font-size: 11px;
            background-color: var(--accent-soft);
            color: var(--accent);
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: capitalize;
        }

        .footer {
            text-align: center;
            font-size: 12px;
            color: var(--text-secondary);
            line-height: 1.5;
        }

        .footer-powered {
            font-family: var(--font-mono);
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 6px;
        }

        .actions {
            display: flex;
            gap: 8px;
            width: 100%;
        }

        .btn {
            flex: 1;
            height: 40px;
            padding: 0 16px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: opacity 140ms var(--ease-out), transform 120ms var(--ease-out);
            font-family: inherit;
            text-decoration: none;
        }
        .btn:active { transform: scale(0.98); }

        .btn-primary {
            background-color: #ededed;
            color: #141415;
        }
        .btn-primary:hover { opacity: 0.9; }

        @media print {
            .wrapper { margin-top: 0; padding-inline: 0; }
            body { background: white; color: black; padding: 0; }
            .wrapper { max-width: 100%; }
            .receipt-card { box-shadow: none; padding: 0; background: white; }
            .receipt-card::after { display: none; }
            .actions { display: none !important; }
        }
    </style>
    @include('layouts.header-styles')
</head>
<body>
    <x-page-header label="Receipt" />
    <h1 style="position:absolute;margin:0"><x-screen-reader-text>Receipt {{ $sale->receipt_number }}</x-screen-reader-text></h1>

<div class="wrapper">
    <div class="receipt-card" id="receipt-container">

        <div class="header">
            <div class="shop-name">{{ $settings->shop_name ?? 'FastPOS Shop' }}</div>
            <div class="shop-info">
                @if(!empty($settings->address)) {{ $settings->address }}<br> @endif
                @if(!empty($settings->city)) {{ $settings->city }}@endif
                @if(!empty($settings->state)), {{ $settings->state }} @endif
                @if(!empty($settings->phone)) <br>Ph: {{ $settings->phone }} @endif
                @if(!empty($settings->email)) · {{ $settings->email }} @endif
            </div>
            @if(!empty($settings->gstin) && ($settings->show_gstin_on_receipt ?? true))
                <div class="gstin-label">GSTIN {{ $settings->gstin }}</div>
            @endif
        </div>

        <div class="details-grid">
            <div class="details-item">
                <span class="details-label">Receipt no</span>
                <span class="details-value">{{ $sale->receipt_number }}</span>
            </div>
            <div class="details-item" style="text-align: right;">
                <span class="details-label">Date & time</span>
                <span class="details-value">{{ $sale->paid_at->format('d M Y, H:i') }}</span>
            </div>
            <div class="details-item">
                <span class="details-label">Billed by</span>
                <span class="details-value" style="font-family: var(--font-sans);">{{ $sale->user->name ?? 'Cashier' }}</span>
            </div>
            <div class="details-item" style="text-align: right; align-items: flex-end;">
                <span class="details-label">Status</span>
                <span class="status-tag" style="color: {{ $sale->is_refunded ? 'var(--danger)' : 'var(--accent)' }};">
                    <span class="status-dot" style="background: {{ $sale->is_refunded ? 'var(--danger)' : 'var(--accent)' }};"></span>
                    {{ $sale->is_refunded ? 'Refunded' : 'Paid' }}
                </span>
            </div>
            @if($sale->customer)
                <div class="details-item details-full" style="border-top: 1px solid var(--border-color); padding-top: 8px; margin-top: 4px;">
                    <span class="details-label">Customer</span>
                    <span class="details-value" style="font-family: var(--font-sans);">{{ $sale->customer->name }}@if($sale->customer->phone) · {{ $sale->customer->phone }}@endif</span>
                </div>
            @endif
        </div>

        <div class="items-list">
            <div class="items-header">
                <span style="flex: 1;">Item</span>
                <span class="item-qty-cell">Qty</span>
                <span class="item-total-cell">Total</span>
            </div>

            @foreach($sale->items as $item)
                <div class="item-row">
                    <div class="item-main">
                        <span class="item-name">{{ $item->product->name ?? 'Unknown product' }}</span>
                        <span class="item-qty-cell">{{ $item->quantity }} @if($item->unit){{ $item->unit->short_name }}@else{{ $item->product->baseUnit->short_name ?? '' }}@endif</span>
                        <span class="item-total-cell">₹{{ number_format($item->total_price, 2) }}</span>
                    </div>
                    <div class="item-details">
                        <span>Base ₹{{ number_format($item->unit_price, 2) }}</span>
                        @if($item->discount_amount > 0)
                            <span>· Disc −₹{{ number_format($item->discount_amount, 2) }}</span>
                        @endif
                        @if($item->tax_rate > 0)
                            <span>· GST {{ $item->tax_rate }}% (₹{{ number_format($item->tax_amount, 2) }})</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="summary-block">
            <div class="summary-row">
                <span>Subtotal</span>
                <span class="num">₹{{ number_format($sale->total_amount + $sale->discount_amount - $sale->tax_amount, 2) }}</span>
            </div>
            <div class="summary-row">
                <span>Tax (GST)</span>
                <span class="num">₹{{ number_format($sale->tax_amount, 2) }}</span>
            </div>
            @if($sale->discount_amount > 0)
                <div class="summary-row" style="color: var(--danger);">
                    <span>Bill discount</span>
                    <span class="num" style="color: var(--danger);">−₹{{ number_format($sale->discount_amount, 2) }}</span>
                </div>
            @endif
            <div class="summary-row summary-total">
                <span>Total</span>
                <span class="value">₹{{ number_format($sale->total_amount, 2) }}</span>
            </div>
        </div>

        <div class="payment-block">
            <div class="payment-row">
                <span class="label">Payment method</span>
                <span class="payment-method-badge">{{ str_replace('_', ' ', $sale->payment_method) }}</span>
            </div>
            @if($sale->payment_method === 'cash')
                <div class="payment-row">
                    <span class="label">Cash tendered</span>
                    <span style="font-family: var(--font-mono);">₹{{ number_format($sale->cash_tendered ?? $sale->total_amount, 2) }}</span>
                </div>
                <div class="payment-row" style="border-top: 1px solid var(--border-color); padding-top: 6px; margin-top: 2px;">
                    <span class="label" style="color: var(--text-dark); font-weight: 500;">Change given</span>
                    <span style="font-family: var(--font-mono);">₹{{ number_format($sale->change_given ?? 0, 2) }}</span>
                </div>
            @elseif($sale->payment_method === 'split')
                <div class="payment-row">
                    <span class="label">Cash paid</span>
                    <span style="font-family: var(--font-mono);">₹{{ number_format($sale->split_cash ?? 0, 2) }}</span>
                </div>
                <div class="payment-row">
                    <span class="label">Digital paid</span>
                    <span style="font-family: var(--font-mono);">₹{{ number_format($sale->split_digital ?? 0, 2) }}</span>
                </div>
            @endif

            @if($sale->customer && $settings->enable_loyalty)
                <div style="border-top: 1px dashed var(--dashed-color); margin-top: 4px; padding-top: 6px; display: flex; flex-direction: column; gap: 4px; font-size: 12px; color: var(--text-secondary);">
                    @if($sale->loyalty_points_earned > 0)
                        <div style="display:flex; justify-content:space-between;">
                            <span>Points earned</span>
                            <span style="font-family: var(--font-mono); color:var(--text-dark);">+{{ number_format($sale->loyalty_points_earned, 2) }} pts</span>
                        </div>
                    @endif
                    @if($sale->loyalty_points_redeemed > 0)
                        <div style="display:flex; justify-content:space-between;">
                            <span>Points redeemed</span>
                            <span style="font-family: var(--font-mono); color:var(--danger);">−{{ number_format($sale->loyalty_points_redeemed, 2) }} pts</span>
                        </div>
                    @endif
                    <div style="display:flex; justify-content:space-between; border-top: 1px solid var(--border-color); padding-top: 4px; font-weight: 500; color: var(--text-dark);">
                        <span>Updated balance</span>
                        <span style="font-family: var(--font-mono);">{{ number_format($sale->customer->loyalty_points, 2) }} pts</span>
                    </div>
                </div>
            @endif
        </div>

        <div class="footer">
            <div>{{ $settings->receipt_footer ?? 'Thank you for shopping with us' }}</div>
            <div class="footer-powered">FastPOS</div>
        </div>
    </div>

    <div class="actions" id="receipt-actions">
        <button onclick="window.print()" class="btn btn-primary">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor" style="width:16px; height:16px;">
                <polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
            </svg>
            Print or save PDF
        </button>
    </div>
</div>

</body>
</html>
