{{--
    POS TERMINAL — Alpine.js handles ALL client-side filtering, searching,
    cart management, GST calculations, change calculations, and split payments.
    Zero server requests on every keystroke/scan.
    Only ONE Livewire call happens at checkout time.
--}}
<div
    x-data="posApp({{ $products->toJson() }}, {{ json_encode([
        'shop_name' => $settings->shop_name,
        'address' => $settings->address,
        'phone' => $settings->phone,
        'gstin' => $settings->gstin,
        'show_gstin' => $settings->show_gstin_on_receipt,
        'footer' => $settings->receipt_footer,
        'currency' => $settings->currency_symbol,
        'enable_loyalty' => (bool)$settings->enable_loyalty,
        'loyalty_earn_rate' => (float)$settings->loyalty_earn_rate,
        'loyalty_redeem_rate' => (float)$settings->loyalty_redeem_rate,
        'loyalty_min_redemption_points' => (float)$settings->loyalty_min_redemption_points,
        'has_active_shift' => (bool)$shift,
    ]) }})"
    x-on:checkout-complete.window="onCheckoutComplete($event.detail)"
    x-on:pos-error.window="alert($event.detail.message)"
    x-on:keydown.window="handleKey($event)"
    :data-active-tab="activeTab"
    class="pos-container">
    <h1 style="position:absolute;margin:0"><x-screen-reader-text>Point of sale</x-screen-reader-text></h1>

    <style>
        /* ── POS Layout & Surface Helpers ── */
        .pos-container {
            display: flex;
            height: calc(100vh - 48px);
            overflow: hidden;
            background: var(--color-bg);
        }
        .pos-left-panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            border-right: 1px solid var(--color-border);
            overflow: hidden;
            min-width: 0;
        }
        .pos-search-bar {
            padding: 12px 16px;
            background: var(--color-surface);
            border-bottom: 1px solid var(--color-border);
            display: flex;
            flex-direction: column;
            gap: 8px;
            position: relative;
            z-index: 50;
        }
        .pos-search-wrap {
            flex: 1;
            position: relative;
            display: flex;
            align-items: center;
        }
        .pos-search-icon {
            position: absolute;
            left: 12px;
            color: var(--color-muted);
            pointer-events: none;
            display: inline-flex;
        }
        .pos-search-input {
            width: 100%;
            height: 38px;
            padding: 0 44px 0 36px;
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            color: var(--color-text);
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color 140ms var(--ease-out);
        }
        .pos-search-input:focus { border-color: var(--color-accent); }
        .pos-search-input::placeholder { color: var(--color-muted); }
        .pos-input-kbd {
            position: absolute;
            right: 10px;
            pointer-events: none;
        }

        .pos-customer-bar {
            display: flex;
            gap: 8px;
            align-items: center;
            background: var(--color-bg-deep);
            padding: 6px 8px;
            border-radius: 8px;
            border: 1px solid var(--color-border);
        }
        .pos-customer-input {
            flex: 1;
            height: 32px;
            padding: 0 40px 0 32px;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            color: var(--color-text);
            font-size: 13px;
            font-family: inherit;
            outline: none;
            transition: border-color 140ms var(--ease-out);
        }
        .pos-customer-input:focus { border-color: var(--color-accent); }
        .pos-customer-input::placeholder { color: var(--color-muted); }

        .category-tabs-container {
            display: flex;
            gap: 6px;
            padding: 8px 16px;
            background: var(--color-surface);
            border-bottom: 1px solid var(--color-border);
            overflow-x: auto;
            flex-shrink: 0;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .category-tabs-container::-webkit-scrollbar { display: none; }
        .category-btn {
            height: 30px;
            padding: 0 12px;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            white-space: nowrap;
            font-family: inherit;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out);
            background: var(--color-surface2);
            color: var(--color-text-secondary);
        }
        .category-btn:hover {
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }
        .category-btn.is-active {
            background: var(--color-accent);
            color: var(--color-accent-ink);
            border-color: var(--color-accent);
        }

        .product-grid-container {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(152px, 1fr));
            gap: 10px;
            align-content: start;
        }
        .product-card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 10px;
            padding: 12px;
            cursor: pointer;
            position: relative;
            box-shadow: var(--shadow-card);
            user-select: none;
            -webkit-user-select: none;
            transition: border-color 140ms var(--ease-out), background-color 140ms var(--ease-out), box-shadow 140ms var(--ease-out), transform 120ms var(--ease-out);
        }
        .product-card:hover {
            border-color: var(--color-accent-border);
            background: var(--color-surface);
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.08);
        }
        .product-card:active { transform: scale(0.98); }
        .product-card.out-of-stock { opacity: 0.55; }
        .product-card-cat {
            font-size: 11px;
            color: var(--color-muted);
            margin-bottom: 4px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            padding-right: 22px;
        }
        .product-card-name {
            font-size: 13px;
            font-weight: 500;
            color: var(--color-text);
            margin-bottom: 8px;
            line-height: 1.35;
        }
        .product-card-price {
            font-family: var(--font-mono);
            font-size: 15px;
            font-weight: 600;
            color: var(--color-text);
            font-variant-numeric: tabular-nums;
        }
        .product-gst-tag {
            font-family: var(--font-mono);
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            color: var(--color-muted);
            font-size: 10px;
            font-weight: 500;
            padding: 1px 5px;
            border-radius: 4px;
            white-space: nowrap;
        }
        .prod-stock-lbl {
            font-family: var(--font-mono);
            font-size: 11px;
            margin-top: 6px;
            font-variant-numeric: tabular-nums;
        }

        /* ── Right Panel (Ticket & Checkout) ── */
        .pos-right-panel {
            width: 408px;
            display: flex;
            flex-direction: column;
            background: var(--color-surface);
            flex-shrink: 0;
        }
        .cart-topbar {
            padding: 10px 14px;
            border-bottom: 1px solid var(--color-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--color-surface);
            flex-shrink: 0;
            gap: 8px;
        }
        .cart-count-tag {
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            color: var(--color-accent-text);
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 500;
            padding: 1px 6px;
            border-radius: 4px;
            font-variant-numeric: tabular-nums;
        }
        .cart-action-pill {
            height: 28px;
            padding: 0 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            cursor: pointer;
            white-space: nowrap;
            background: var(--color-surface2);
            color: var(--color-text-secondary);
            border: 1px solid var(--color-border);
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out);
        }
        .cart-action-pill:hover {
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }
        .cart-action-pill.is-active {
            background: var(--color-accent-soft);
            border-color: var(--color-accent-border);
            color: var(--color-accent-text);
        }
        .cart-action-pill.is-danger {
            color: var(--color-danger);
        }
        .cart-action-pill.is-danger:hover {
            border-color: rgba(229, 72, 77, 0.35);
            background: rgba(229, 72, 77, 0.1);
        }
        .cart-action-pill.is-warning {
            color: var(--color-warning);
        }

        .cart-header-grid {
            display: grid;
            grid-template-columns: minmax(60px, 1fr) 120px 92px 28px;
            gap: 0;
            padding: 6px 10px;
            background: var(--color-bg-deep);
            border-bottom: 1px solid var(--color-border);
            flex-shrink: 0;
            align-items: center;
            font-size: 11px;
            font-weight: 500;
            color: var(--color-muted);
        }
        .cart-item-row {
            display: grid;
            grid-template-columns: minmax(60px, 1fr) 120px 92px 28px;
            gap: 0;
            padding: 8px 10px;
            border-bottom: 1px solid var(--color-border);
            align-items: center;
            content-visibility: auto;
            contain-intrinsic-size: 56px;
            transition: background-color 120ms var(--ease-out);
            user-select: none;
            -webkit-user-select: none;
        }
        .cart-item-row:hover { background: var(--color-row-hover); }
        .cart-item-row.compact {
            padding-top: 6px !important;
            padding-bottom: 6px !important;
        }
        .cart-rows-scroll {
            flex: 1;
            overflow-y: auto;
            min-height: 150px;
        }
        .cart-category-header {
            background: var(--color-bg-deep);
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 500;
            color: var(--color-accent-text);
            border-bottom: 1px solid var(--color-border);
            display: block;
            width: 100%;
        }

        .qty-stepper-btn {
            width: 26px;
            height: 26px;
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            color: var(--color-text-secondary);
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            line-height: 1;
            transition: background-color 120ms var(--ease-out), border-color 120ms var(--ease-out), color 120ms var(--ease-out);
        }
        .qty-stepper-btn:hover {
            background: var(--color-surface2);
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }
        .qty-value-btn {
            min-width: 34px;
            height: 26px;
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--color-text);
            font-family: var(--font-mono);
            font-size: 12px;
            font-weight: 500;
            padding: 0 6px;
            cursor: pointer;
            font-variant-numeric: tabular-nums;
            transition: border-color 120ms var(--ease-out);
        }
        .qty-value-btn:hover { border-color: var(--color-accent); }

        .cart-totals-section {
            border-top: 1px solid var(--color-border-strong);
            padding: 12px 14px;
            background: var(--color-surface);
            flex-shrink: 0;
        }
        .ticket-option-card {
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 8px 10px;
            cursor: pointer;
            transition: border-color 140ms var(--ease-out);
        }
        .ticket-option-card:hover { border-color: var(--color-border-strong); }
        .ticket-option-card.is-warn { border-color: rgba(245, 158, 11, 0.45); }
        .ticket-option-card.is-active { border-color: var(--color-success); }

        .totals-summary-card {
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }

        .payment-selector-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 4px;
            margin-bottom: 10px;
        }
        .pay-method-btn {
            border: 1px solid var(--color-border);
            border-radius: 6px;
            font-size: 11px;
            font-weight: 500;
            font-family: inherit;
            height: 30px;
            padding: 0 4px;
            cursor: pointer;
            text-align: center;
            text-transform: capitalize;
            background: var(--color-surface2);
            color: var(--color-text-secondary);
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out);
            -webkit-tap-highlight-color: transparent;
        }
        .pay-method-btn:hover {
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }
        .pay-method-btn.is-selected,
        .pay-method-btn.is-active {
            background: var(--color-accent);
            color: var(--color-accent-ink);
            border-color: var(--color-accent);
        }
        .pay-method-btn.is-disabled,
        .pay-method-btn.is-disabled-hint {
            background: var(--color-bg-deep);
            color: var(--color-muted);
            border-style: dashed;
        }

        .cash-tendered-container { margin-bottom: 10px; }
        .cash-tendered-btn {
            width: 100%;
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 8px 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: border-color 140ms var(--ease-out);
        }
        .cash-tendered-btn:hover { border-color: var(--color-accent); }

        .split-payment-box {
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 10px;
            display: grid;
            gap: 8px;
        }

        .hold-btn {
            height: 38px;
            padding: 0 12px;
            border-radius: 8px;
            border: 1px solid var(--color-border);
            background: var(--color-surface2);
            color: var(--color-warning);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            white-space: nowrap;
            transition: border-color 140ms var(--ease-out), background-color 140ms var(--ease-out), transform 120ms var(--ease-out);
        }
        .hold-btn:hover { border-color: rgba(245, 158, 11, 0.4); }
        .hold-btn:active { transform: scale(0.98); }

        .checkout-btn {
            flex: 1;
            height: 38px;
            padding: 0 14px;
            background: var(--color-accent);
            color: var(--color-accent-ink);
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 140ms var(--ease-out), transform 120ms var(--ease-out), opacity 140ms var(--ease-out);
        }
        .checkout-btn:hover { background: var(--color-accent-hov); }
        .checkout-btn:active { transform: scale(0.98); }
        .checkout-btn .kbd,
        .btn-accent .kbd {
            background: rgba(255, 255, 255, 0.18);
            border-color: rgba(255, 255, 255, 0.32);
            color: #ffffff;
        }

        /* ── Numpad & Dialog Modals ── */
        .numpad-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: var(--color-backdrop);
            z-index: 2300;
            align-items: center;
            justify-content: center;
        }
        .numpad-overlay.open { display: flex !important; }
        .numpad-box {
            background: var(--color-surface);
            border: 1px solid var(--color-border-strong);
            border-radius: 16px;
            padding: 20px;
            width: 312px;
            max-width: 92vw;
            box-shadow: var(--shadow-modal);
        }
        .numpad-display {
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 12px 14px;
            margin-bottom: 12px;
            text-align: right;
        }
        .numpad-total { font-size: 12px; color: var(--color-muted); margin-bottom: 4px; font-family: var(--font-mono); }
        .numpad-amount {
            font-family: var(--font-mono);
            font-size: 28px;
            font-weight: 500;
            color: var(--color-text);
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
        }
        .numpad-change {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 500;
            color: var(--color-accent-text);
            margin-top: 4px;
            font-variant-numeric: tabular-nums;
        }
        .numpad-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 6px;
            margin-bottom: 6px;
        }
        .numpad-key {
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            color: var(--color-text);
            font-family: var(--font-mono);
            font-size: 16px;
            font-weight: 500;
            padding: 12px 8px;
            cursor: pointer;
            transition: background-color 120ms var(--ease-out), border-color 120ms var(--ease-out), transform 100ms var(--ease-out);
            -webkit-tap-highlight-color: transparent;
        }
        .numpad-key:hover { border-color: var(--color-border-strong); }
        .numpad-key:active { transform: scale(0.98); }
        .numpad-key.key-clear {
            background: rgba(229, 72, 77, 0.12);
            color: var(--color-danger);
            border-color: rgba(229, 72, 77, 0.28);
            font-family: var(--font-sans);
        }
        .numpad-key.key-del {
            background: rgba(245, 158, 11, 0.12);
            color: var(--color-warning);
            border-color: rgba(245, 158, 11, 0.28);
        }
        .numpad-key.key-confirm {
            grid-column: span 3;
            background: var(--color-accent);
            color: var(--color-accent-ink);
            border-color: var(--color-accent);
            font-family: var(--font-sans);
            font-size: 14px;
            font-weight: 600;
        }
        .numpad-key.key-confirm:hover { background: var(--color-accent-hov); }
        .numpad-quick { display: flex; gap: 4px; margin-bottom: 8px; }
        .numpad-quick-btn {
            flex: 1;
            background: var(--color-bg-deep);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            color: var(--color-text-secondary);
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 500;
            padding: 6px 4px;
            cursor: pointer;
            text-align: center;
            transition: background-color 120ms var(--ease-out), border-color 120ms var(--ease-out), color 120ms var(--ease-out);
        }
        .numpad-quick-btn:hover { border-color: var(--color-border-strong); color: var(--color-text); }
        .numpad-quick-btn.is-active {
            background: var(--color-accent);
            color: var(--color-accent-ink);
            border-color: var(--color-accent);
        }

        .pos-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            top: 48px;
            background: var(--color-backdrop);
            z-index: 999;
        }

        /* Responsive styling for short height screens */
        @media (max-height: 640px) {
            .numpad-box { padding: 12px !important; border-radius: 12px !important; width: 292px !important; }
            .numpad-display { padding: 8px 10px !important; margin-bottom: 8px !important; }
            .numpad-amount { font-size: 22px !important; }
            .numpad-total, .numpad-change { font-size: 11px !important; }
            .numpad-grid { gap: 4px !important; margin-bottom: 4px !important; }
            .numpad-key { padding: 8px !important; font-size: 14px !important; border-radius: 6px !important; }
            .numpad-quick { margin-bottom: 6px !important; gap: 4px !important; }
            .numpad-quick-btn { padding: 4px 2px !important; font-size: 10px !important; }
            .cart-item-row { padding: 4px 8px !important; }
            .cart-rows-scroll { min-height: 120px !important; }
            .cart-totals-section { padding: 8px 10px !important; }
            .payment-selector-grid { margin-bottom: 6px !important; gap: 4px !important; }
            .pay-method-btn { height: 26px !important; font-size: 10px !important; }
            .cash-tendered-container { margin-bottom: 6px !important; }
            .cash-tendered-btn { padding: 6px 8px !important; }
            .split-payment-box { padding: 6px !important; margin-bottom: 6px !important; gap: 4px !important; }
            .hold-btn, .checkout-btn { height: 32px !important; font-size: 12px !important; }
        }

        @media (max-width: 460px) {
            .pos-right-panel { width: 100% !important; max-width: 100% !important; }
            .cart-header-grid { display: none !important; }
            .cart-item-row {
                display: grid !important;
                grid-template-columns: 1fr auto !important;
                grid-template-rows: auto auto !important;
                grid-template-areas:
                    "name total"
                    "qtydisc delete" !important;
                gap: 6px 8px !important;
                padding: 8px 10px !important;
            }
            .cart-item-row > div:nth-child(1) { grid-area: name !important; padding-right: 0 !important; }
            .cart-item-row > div:nth-child(2) { grid-area: qtydisc !important; justify-content: flex-start !important; }
            .cart-item-row > div:nth-child(3) { grid-area: total !important; justify-content: flex-end !important; }
            .cart-item-row > div:nth-child(4) { grid-area: delete !important; justify-content: flex-end !important; }
            .mobile-hide-group { display: none !important; }
        }

        @media (max-width: 992px) {
            .pos-left-panel { width: 100% !important; flex: 1 !important; border-right: none; }
            .pos-backdrop.active { display: block !important; }
            .pos-right-panel {
                position: fixed !important;
                top: 48px !important;
                right: 0 !important;
                bottom: 0 !important;
                width: 400px !important;
                max-width: 88% !important;
                z-index: 1000 !important;
                box-shadow: -12px 0 32px rgba(0, 0, 0, 0.5) !important;
                transform: translateX(100%);
                transition: transform 220ms var(--ease-out) !important;
                display: flex !important;
            }
            .pos-container[data-active-tab="cart"] .pos-right-panel {
                transform: translateX(0) !important;
            }
            .mobile-only-close { display: inline-flex !important; }
            .mobile-cart-toggle { display: inline-flex !important; }
            .walkin-label { display: none !important; }
        }

        @media (max-width: 1200px) {
            .product-grid-container {
                grid-template-columns: repeat(auto-fill, minmax(124px, 1fr)) !important;
                gap: 8px !important;
                padding: 12px !important;
            }
            .product-card { padding: 10px !important; }
        }
    </style>

    {{-- ══════════════════════════════════════════ --}}
    {{-- LEFT PANEL: Product Search + Grid          --}}
    {{-- ══════════════════════════════════════════ --}}
    <div class="pos-left-panel">

        {{-- Search & Customer Bar --}}
        <div class="pos-search-bar">

            <div style="display:flex; gap:8px; width:100%;">
                {{-- Barcode input --}}
                <div class="pos-search-wrap">
                    <span class="pos-search-icon" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    </span>
                    <input
                        x-ref="barcodeInput"
                        x-model="barcodeQuery"
                        x-on:keydown.enter.prevent="scanBarcode()"
                        placeholder="Scan barcode or search product"
                        class="pos-search-input"
                        id="pos-search">
                    <span class="kbd pos-input-kbd">F2</span>
                </div>
                <button x-on:click="scanBarcode()" class="btn btn-primary" style="height:38px; padding:0 16px;">Add</button>
                <button type="button" x-on:click="activeTab = (activeTab === 'cart' ? 'products' : 'cart')" class="btn btn-ghost mobile-cart-toggle" style="display:none; height:38px; padding:0 12px;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span class="cart-count-tag" x-text="cart.length"></span>
                </button>
            </div>

            {{-- Customer Selector / Khata Management --}}
            <div class="pos-customer-bar" wire:ignore>
                <div style="flex:1; position:relative; display:flex; gap:8px; align-items:center;">
                    <span style="position:absolute; left:10px; color:var(--color-muted); pointer-events:none; display:inline-flex;" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </span>
                    <input
                        x-ref="customerSearchInput"
                        id="pos-customer-search"
                        x-model="customerQuery"
                        x-on:input.debounce.250ms="searchCustomer()"
                        x-on:keydown.arrow-down.prevent="customerFocusedIndex = Math.min(customerResults.length - 1, customerFocusedIndex + 1)"
                        x-on:keydown.arrow-up.prevent="customerFocusedIndex = Math.max(-1, customerFocusedIndex - 1)"
                        x-on:keydown.enter.prevent="if (customerFocusedIndex >= 0 && customerFocusedIndex < customerResults.length) { selectCustomer(customerResults[customerFocusedIndex]); } else if (customerResults.length > 0) { selectCustomer(customerResults[0]); }"
                        placeholder="Find customer by name or phone"
                        class="pos-customer-input">
                    <span class="kbd" style="position:absolute; right:76px; pointer-events:none;">F3</span>

                    <button type="button" x-on:click="showAddCustomer = true" class="btn btn-ghost btn-sm" style="height:32px; flex-shrink:0;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        New
                    </button>

                    {{-- Search Dropdown --}}
                    <div x-show="customerResults.length > 0" style="position:absolute; top:100%; left:0; right:0; background:var(--color-surface); border:1px solid var(--color-border-strong); border-radius:8px; z-index:100; max-height:200px; overflow-y:auto; margin-top:4px; box-shadow:var(--shadow-modal);">
                        <template x-for="(c, index) in customerResults" :key="c.id">
                            <div x-on:mousedown.prevent.stop="selectCustomer(c)"
                                 x-on:touchstart.prevent.stop="selectCustomer(c)"
                                 :style="customerFocusedIndex === index ? 'background:var(--color-surface2); padding:8px 12px; cursor:pointer; border-bottom:1px solid var(--color-border); display:flex; justify-content:space-between; font-size:13px;' : 'padding:8px 12px; cursor:pointer; border-bottom:1px solid var(--color-border); display:flex; justify-content:space-between; font-size:13px; background:transparent;'"
                                 x-on:mouseenter="customerFocusedIndex = index"
                                 x-on:mouseleave="customerFocusedIndex = -1">
                                <span x-text="c.name + ' (' + (c.phone || 'no phone') + ')'"></span>
                                <span class="mono" style="color:var(--color-danger); font-weight:500; margin-left:auto;" x-text="parseFloat(c.credit_balance) > 0 ? '₹' + c.credit_balance : ''"></span>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Selected Customer Card --}}
                <div style="display:flex; align-items:center; gap:8px;">
                    <template x-if="selectedCustomer">
                        <div style="display:flex; align-items:center; gap:8px; background:var(--color-surface2); border:1px solid var(--color-border); padding:4px 8px; border-radius:6px; font-size:12px;">
                            <span style="font-weight:500; color:var(--color-accent-text);" x-text="selectedCustomer.name"></span>
                            <template x-if="parseFloat(selectedCustomer.credit_balance) > 0">
                                <span class="mono" style="color:var(--color-danger); font-weight:500;" x-text="'Bal ₹' + selectedCustomer.credit_balance"></span>
                            </template>
                            <button x-on:click.prevent.stop="deselectCustomer()"
                                style="width:20px; height:20px; background:transparent; border:none; color:var(--color-muted); cursor:pointer; border-radius:4px; display:flex; align-items:center; justify-content:center; padding:0;"
                                title="Clear customer"
                                x-on:mouseenter="$el.style.color='var(--color-danger)';"
                                x-on:mouseleave="$el.style.color='var(--color-muted)';">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                            </button>
                        </div>
                    </template>
                    <template x-if="!selectedCustomer">
                        <span class="walkin-label" style="font-size:12px; color:var(--color-muted); padding:0 4px;">Walk-in customer</span>
                    </template>
                </div>
            </div>
        </div>

        {{-- Category Tabs --}}
        <div class="category-tabs-container">
            <button x-on:click="filterCat = 0"
                class="category-btn"
                :class="filterCat===0 ? 'is-active' : ''">
                All
            </button>
            @foreach($categories as $cat)
            <button x-on:click="filterCat = {{ $cat->id }}"
                class="category-btn"
                :class="filterCat==={{ $cat->id }} ? 'is-active' : ''">
                {{ $cat->name }}
            </button>
            @endforeach
        </div>

        {{-- Product Grid --}}
        <div class="product-grid-container" wire:ignore>
            <template x-for="p in filteredProducts" :key="p.id">
                <div x-on:click="addToCart(p)"
                    x-on:mousedown="startHold(p)"
                    x-on:mouseup="clearHold()"
                    x-on:mouseleave="clearHold()"
                    x-on:touchstart="startHold(p)"
                    x-on:touchend="clearHold()"
                    :class="p.stock <= 0 ? 'product-card out-of-stock' : 'product-card'">

                    <div style="position:absolute; top:8px; right:8px; z-index:5;" class="no-print">
                        <button type="button"
                            x-on:click.prevent.stop="openQtyNumpad(p)"
                            style="width:24px; height:24px; background:var(--color-bg-deep); border:1px solid var(--color-border); color:var(--color-muted); border-radius:6px; cursor:pointer; display:flex; align-items:center; justify-content:center; padding:0; transition:border-color 140ms var(--ease-out), color 140ms var(--ease-out);"
                            x-on:mouseenter="$el.style.borderColor='var(--color-border-strong)'; $el.style.color='var(--color-text)'"
                            x-on:mouseleave="$el.style.borderColor='var(--color-border)'; $el.style.color='var(--color-muted)'"
                            title="Set custom quantity">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" stroke="currentColor" style="width:13px; height:13px;">
                                <rect x="4" y="2" width="16" height="20" rx="2"/><line x1="8" y1="6" x2="16" y2="6"/><line x1="16" y1="14" x2="16" y2="18"/><line x1="8" y1="10" x2="8.01" y2="10"/><line x1="12" y1="10" x2="12.01" y2="10"/><line x1="16" y1="10" x2="16.01" y2="10"/><line x1="8" y1="14" x2="8.01" y2="14"/><line x1="12" y1="14" x2="12.01" y2="14"/><line x1="8" y1="18" x2="8.01" y2="18"/><line x1="12" y1="18" x2="12.01" y2="18"/>
                            </svg>
                        </button>
                    </div>

                    <div class="product-card-cat" x-text="p.category"></div>
                    <div class="product-card-name" x-text="p.name"></div>
                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                        <span class="product-card-price" x-text="'₹' + p.price.toFixed(2)"></span>
                        <template x-if="p.taxRate > 0">
                            <span class="product-gst-tag" x-text="p.taxRate + '% GST'"></span>
                        </template>
                    </div>
                    <div class="product-card-stock prod-stock-lbl" :style="p.stock <= 5 ? 'color:var(--color-danger)' : 'color:var(--color-muted)'" x-text="p.stock + ' ' + p.base_unit.short_name + ' in stock'"></div>
                </div>
            </template>
            <template x-if="filteredProducts.length === 0">
                <div style="grid-column:1/-1; text-align:center; padding:48px 16px; color:var(--color-muted); font-size:13px;">No matching products</div>
            </template>
        </div>
    </div>

    {{-- RIGHT PANEL: Cart + Checkout --}}
    <div class="pos-backdrop" :class="activeTab === 'cart' ? 'active' : ''" x-on:click="activeTab = 'products'"></div>

    <div class="pos-right-panel">

        {{-- Cart Header --}}
        <div class="cart-topbar">
            <span style="display:flex; align-items:center; gap:6px; min-width:0; flex-shrink:0;">
                <button type="button" class="mobile-only-close" x-on:click="activeTab = 'products'" style="display:none; background:none; border:none; color:var(--color-text-secondary); cursor:pointer; padding:4px; align-items:center;" aria-label="Close cart">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
                <button type="button" x-on:click="showCartModal = true" style="background:none; border:none; color:var(--color-text); font-weight:500; font-size:14px; display:inline-flex; align-items:center; gap:6px; cursor:pointer; padding:0; font-family:inherit;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span>Ticket</span>
                    <span class="cart-count-tag" x-text="cart.length"></span>
                </button>
            </span>

            <div style="display:flex; gap:4px; align-items:center;">
                <button type="button" x-on:click="cartGrouped = !cartGrouped" class="cart-action-pill mobile-hide-group" :class="cartGrouped ? 'is-active' : ''">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                    Group
                </button>
                <button type="button" x-on:click="clearCart()" class="cart-action-pill is-danger">
                    Clear
                    <span class="kbd" style="font-size:10px; padding:2px 4px;">F9</span>
                </button>
                <button type="button" x-on:click="showHeldBillsModal = true" class="cart-action-pill is-warning">
                    Held <span class="mono" x-text="heldBills.length">0</span>
                </button>
            </div>
        </div>

        {{-- Cart Table --}}
        <div style="flex:1; overflow:hidden; display:flex; flex-direction:column; position:relative;" wire:ignore>

            <div class="cart-header-grid">
                <span>Item</span>
                <span style="text-align:center;">Qty / disc</span>
                <span style="text-align:right;">Total</span>
                <span></span>
            </div>

            <template x-if="cart.length === 0">
                <div style="flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:24px; color:var(--color-muted); text-align:center;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:8px; opacity:0.6;"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <p style="font-size:13px; font-weight:500; margin:0; color:var(--color-text-secondary);">Ticket is empty</p>
                    <p style="font-size:12px; color:var(--color-muted); margin:4px 0 0;">Scan a barcode or select an item</p>
                </div>
            </template>

            <div class="cart-rows-scroll" x-ref="cartScroll">
            <template x-for="(item, idx) in sortedCart" :key="item.id">
                <div x-data="{ get origIdx() { return cart.findIndex(i => i.id === item.id); } }" style="display:contents;">

                    <template x-if="cartGrouped && (idx === 0 || sortedCart[idx-1].category !== item.category)">
                        <div class="cart-category-header">
                            <span x-text="item.category || 'General'"></span>
                        </div>
                    </template>

                    <div class="cart-item-row"
                        x-on:mousedown="startHold(item, origIdx)"
                        x-on:mouseup="clearHold()"
                        x-on:mouseleave="clearHold()"
                        x-on:touchstart="startHold(item, origIdx)"
                        x-on:touchend="clearHold()">

                        <div style="min-width:0; padding-right:6px; display:flex; flex-direction:column; justify-content:center; line-height:1.3;">
                            <div class="cart-item-name" style="font-weight:500; color:var(--color-text); font-size:13px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" x-text="item.name"></div>
                            <div class="cart-item-sub" style="display:flex; align-items:center; gap:4px; margin-top:2px;">
                                <span class="mono" style="font-size:11px; color:var(--color-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" x-text="'₹' + item.price.toFixed(2) + ' / ' + item.unitShortName"></span>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; justify-content:center; gap:4px;">
                            <div style="display:flex; align-items:center; justify-content:center; gap:2px;">
                                <button type="button" x-on:click="changeQty(origIdx, -1)" x-on:mousedown.stop x-on:touchstart.stop class="qty-stepper-btn">−</button>
                                <button type="button" x-on:click="openQtyNumpad(item, origIdx)" x-on:mousedown.stop x-on:touchstart.stop class="qty-value-btn">
                                    <span x-text="item.qty"></span>
                                </button>
                                <button type="button" x-on:click="changeQty(origIdx, 1)" x-on:mousedown.stop x-on:touchstart.stop class="qty-stepper-btn">+</button>
                            </div>
                            <button type="button" x-on:click="openItemDiscount(origIdx)" x-on:mousedown.stop x-on:touchstart.stop
                                title="Item discount"
                                :style="item.itemDiscount > 0 ? 'padding:0 6px; border-radius:6px; font-size:11px; font-family:var(--font-mono); font-weight:500; background:rgba(245,158,11,0.12); color:var(--color-warning); border:1px solid rgba(245,158,11,0.3); cursor:pointer; height:26px; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;' : 'width:26px; height:26px; border-radius:6px; font-size:12px; background:var(--color-bg-deep); color:var(--color-muted); border:1px solid var(--color-border); cursor:pointer; font-family:var(--font-mono); display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;'">
                                <template x-if="item.itemDiscount <= 0">
                                    <span>%</span>
                                </template>
                                <template x-if="item.itemDiscount > 0">
                                    <span x-text="'−' + (item.itemDiscount * item.qty).toFixed(0)"></span>
                                </template>
                            </button>
                        </div>

                        <div class="mono" style="font-weight:500; color:var(--color-text); font-size:12px; text-align:right; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; padding-right:4px;" x-text="'₹' + itemTotalPrice(item).toFixed(2)"></div>

                        <div style="display:flex; justify-content:center;">
                            <button x-on:click.prevent.stop="removeItem(origIdx)" x-on:mousedown.stop x-on:touchstart.stop
                                title="Remove item"
                                style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:0; display:flex; align-items:center; justify-content:center; border-radius:6px; width:26px; height:26px; transition:color 120ms var(--ease-out), background-color 120ms var(--ease-out);"
                                x-on:mouseenter="$el.style.color='var(--color-danger)'; $el.style.background='rgba(229,72,77,0.1)'" x-on:mouseleave="$el.style.color='var(--color-muted)'; $el.style.background='transparent'">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="width:14px; height:14px;">
                                    <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
            </div>
        </div>

        {{-- Cart Totals Section --}}
        <div class="cart-totals-section">

            {{-- Discount + Loyalty cards --}}
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:8px; margin-bottom:8px;">

                {{-- Discount Card --}}
                <div x-on:click="openBillDiscount()"
                    class="ticket-option-card"
                    :class="discount > 0 ? 'is-warn' : ''">
                    <div style="font-size:11px; font-weight:500; color:var(--color-muted); margin-bottom:2px;">Discount</div>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:4px;">
                        <template x-if="discount <= 0">
                            <span style="font-size:12px; font-weight:500; color:var(--color-text-secondary);">Add discount</span>
                        </template>
                        <template x-if="discount > 0">
                            <span class="mono" style="font-size:12px; font-weight:500; color:var(--color-warning);"
                                x-text="discountType === 'percent' ? discountValue + '% (−₹' + discount.toFixed(2) + ')' : '−₹' + discount.toFixed(2)"></span>
                        </template>
                        <div style="display:flex; align-items:center; gap:4px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-muted);"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            <template x-if="discount > 0">
                                <button type="button"
                                    x-on:click.stop="discountValue = 0; discountType = 'flat';"
                                    style="background:none; border:none; color:var(--color-danger); cursor:pointer; padding:0; display:inline-flex;"
                                    title="Clear discount">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Loyalty Card --}}
                <template x-if="business.enable_loyalty && selectedCustomer">
                    <div class="ticket-option-card"
                        :class="redeemPoints ? 'is-active' : ''"
                        :style="parseFloat(selectedCustomer.loyalty_points || 0) < business.loyalty_min_redemption_points ? 'opacity:0.55; cursor:default;' : ''"
                        x-on:click="if(parseFloat(selectedCustomer.loyalty_points || 0) >= business.loyalty_min_redemption_points){ redeemPoints = !redeemPoints; if(!redeemPoints){ pointsToRedeem = 0; } }">
                        <div class="mono" style="font-size:11px; font-weight:500; color:var(--color-muted); margin-bottom:2px;"
                            x-text="'Loyalty · ' + (parseFloat(selectedCustomer.loyalty_points || 0)).toFixed(0) + ' pts'"></div>
                        <div style="display:flex; align-items:center; justify-content:space-between;">
                            <template x-if="parseFloat(selectedCustomer.loyalty_points || 0) >= business.loyalty_min_redemption_points">
                                <template x-if="!redeemPoints">
                                    <span style="font-size:12px; font-weight:500; color:var(--color-accent-text);">Redeem points</span>
                                </template>
                            </template>
                            <template x-if="parseFloat(selectedCustomer.loyalty_points || 0) >= business.loyalty_min_redemption_points">
                                <template x-if="redeemPoints">
                                    <span class="mono" style="font-size:12px; font-weight:500; color:var(--color-success);"
                                        x-text="'−₹' + loyaltyDiscountAmount.toFixed(2)"></span>
                                </template>
                            </template>
                            <template x-if="parseFloat(selectedCustomer.loyalty_points || 0) < business.loyalty_min_redemption_points">
                                <span style="font-size:11px; color:var(--color-muted);"
                                    x-text="'Min ' + business.loyalty_min_redemption_points + ' pts'"></span>
                            </template>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" :style="redeemPoints ? 'color:var(--color-success);' : 'color:var(--color-muted);'"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                        </div>
                    </div>
                </template>
                <template x-if="!business.enable_loyalty || !selectedCustomer">
                    <div class="ticket-option-card" style="opacity:0.5; cursor:default;">
                        <div style="font-size:11px; font-weight:500; color:var(--color-muted); margin-bottom:2px;">Loyalty</div>
                        <span style="font-size:12px; color:var(--color-muted);">Select customer</span>
                    </div>
                </template>
            </div>

            {{-- Loyalty redeem input --}}
            <template x-if="redeemPoints && selectedCustomer">
                <div style="background:var(--color-bg-deep); border:1px solid rgba(5,150,105,0.32); border-radius:8px; padding:6px 10px; margin-bottom:8px; display:flex; align-items:center; gap:8px;">
                    <span style="font-size:12px; color:var(--color-text-secondary); white-space:nowrap; flex-shrink:0;">Redeem pts</span>
                    <input type="number"
                        x-model.number="pointsToRedeem"
                        :max="maxPointsRedeemable"
                        min="0"
                        step="1"
                        x-on:input="if(parseFloat(pointsToRedeem) > maxPointsRedeemable) pointsToRedeem = Math.floor(maxPointsRedeemable);"
                        class="mono"
                        style="flex:1; height:28px; padding:0 8px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:6px; color:var(--color-text); font-size:12px; outline:none; text-align:right; min-width:0;">
                    <span class="mono" style="font-size:12px; color:var(--color-success); font-weight:500; white-space:nowrap; flex-shrink:0;"
                        x-text="'−₹' + loyaltyDiscountAmount.toFixed(2)"></span>
                </div>
            </template>

            {{-- Amount Summary --}}
            <div class="totals-summary-card">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                    <span style="font-size:12px; color:var(--color-muted);">Subtotal + GST</span>
                    <span class="mono" style="font-size:12px; color:var(--color-text-secondary);">
                        <span x-text="'₹' + subtotal.toFixed(2)"></span>
                        <span style="color:var(--color-muted);"> + </span>
                        <span x-text="'₹' + taxAmount.toFixed(2)"></span>
                    </span>
                </div>
                <template x-if="discount > 0">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <span style="font-size:12px; color:var(--color-warning);">Bill discount</span>
                        <span class="mono" style="font-size:12px; color:var(--color-warning);" x-text="'−₹' + discount.toFixed(2)"></span>
                    </div>
                </template>
                <template x-if="calculatedPointsEarned > 0">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <span style="font-size:12px; color:var(--color-success);">Points earned</span>
                        <span class="mono" style="font-size:12px; color:var(--color-success);" x-text="'+' + calculatedPointsEarned.toFixed(2) + ' pts'"></span>
                    </div>
                </template>
                <template x-if="loyaltyDiscountAmount > 0">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                        <span style="font-size:12px; color:var(--color-success);">Loyalty redeemed</span>
                        <span class="mono" style="font-size:12px; color:var(--color-success);" x-text="'−₹' + loyaltyDiscountAmount.toFixed(2)"></span>
                    </div>
                </template>
                <div style="display:flex; justify-content:space-between; align-items:baseline; border-top:1px solid var(--color-border); padding-top:8px; margin-top:6px;">
                    <span style="font-size:13px; font-weight:500; color:var(--color-text);">Total due</span>
                    <span class="mono" style="font-size:22px; font-weight:600; color:var(--color-accent-text);" x-text="'₹' + grandTotal.toFixed(2)"></span>
                </div>
            </div>

            {{-- Payment Selector --}}
            <div class="payment-selector-grid">
                <template x-for="method in ['cash','card','upi','split','on_account']" :key="method">
                    <button x-on:click="selectPaymentMethod(method)"
                        class="pay-method-btn"
                        :class="paymentMethod===method ? 'is-selected' : (method === 'on_account' && !selectedCustomer ? 'is-disabled' : '')"
                        :title="method==='on_account' && !selectedCustomer ? 'Select a customer to buy on account' : ''">
                        <span x-text="method.replace('_', ' ')"></span>
                    </button>
                </template>
            </div>

            {{-- Cash Tendered --}}
            <div x-show="paymentMethod === 'cash'" class="cash-tendered-container">
                <button type="button" x-on:click="openNumpad()" class="cash-tendered-btn">
                    <div style="text-align:left;">
                        <div style="font-size:11px; color:var(--color-muted);">Cash tendered</div>
                        <div class="mono" style="font-size:16px; font-weight:500; color:var(--color-text);" x-text="'₹' + cashTendered.toFixed(2)"></div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:11px; color:var(--color-muted);">Change</div>
                        <div class="mono" style="font-size:16px; font-weight:500; color:var(--color-accent-text);" x-text="'₹' + changeDue.toFixed(2)"></div>
                    </div>
                </button>
            </div>

            {{-- Split Payment --}}
            <div x-show="paymentMethod === 'split'" class="split-payment-box">
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <label class="form-label" style="margin:0; font-size:12px;">Cash portion (₹)</label>
                    <input type="number" x-model.number="splitCash" x-on:input="recalcSplit('cash')" min="0" step="1" class="mono" style="width:120px; height:28px; padding:0 8px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:6px; color:var(--color-text); outline:none; text-align:right; font-size:13px;">
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center;">
                    <label class="form-label" style="margin:0; font-size:12px;">Digital portion (₹)</label>
                    <input type="number" x-model.number="splitDigital" x-on:input="recalcSplit('digital')" min="0" step="1" class="mono" style="width:120px; height:28px; padding:0 8px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:6px; color:var(--color-text); outline:none; text-align:right; font-size:13px;">
                </div>
                <div x-show="splitCash + splitDigital !== grandTotal" class="mono" style="color:var(--color-danger); font-size:11px; text-align:center;">
                    Sum (₹<span x-text="(splitCash + splitDigital).toFixed(2)"></span>) must equal ₹<span x-text="grandTotal.toFixed(2)"></span>
                </div>
            </div>

            {{-- Checkout & Hold --}}
            <div style="display:flex; gap:8px; align-items:center;">
                <button type="button" x-on:click="holdBill()" class="hold-btn">
                    Hold
                    <span class="kbd">F4</span>
                </button>
                <button
                    x-on:click="checkout()"
                    :disabled="cart.length === 0 || processing || (paymentMethod === 'split' && splitCash + splitDigital !== grandTotal)"
                    class="checkout-btn"
                    :style="cart.length === 0 || (paymentMethod === 'split' && splitCash + splitDigital !== grandTotal) ? 'opacity:0.45;cursor:not-allowed;' : ''">
                    <span x-show="!processing" style="display:inline-flex; align-items:center; gap:6px;">
                        Checkout
                        <span class="kbd">F8</span>
                    </span>
                    <span x-show="processing">Processing</span>
                </button>
            </div>
        </div>{{-- end .cart-totals-section --}}
    </div>{{-- end .pos-right-panel --}}

    {{-- Cash Tendered Numpad Modal --}}
    <div class="numpad-overlay" :class="showNumpad ? 'open' : ''" x-on:click.self="showNumpad = false">
        <div class="numpad-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <span style="font-weight:500; font-size:15px; color:var(--color-text);">Cash tendered</span>
                <button x-on:click="showNumpad = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:inline-flex;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="numpad-display">
                <div class="numpad-total" x-text="'Total due: ₹' + grandTotal.toFixed(2)"></div>
                <div class="numpad-amount" x-text="numpadDisplay || '0'"></div>
                <div class="numpad-change" x-show="parseFloat(numpadDisplay||0) >= grandTotal" x-text="'Change: ₹' + Math.max(0, parseFloat(numpadDisplay||0) - grandTotal).toFixed(2)"></div>
            </div>
            <div class="numpad-quick">
                <button class="numpad-quick-btn" x-on:click="numpadSet(grandTotal)">Exact</button>
                <button class="numpad-quick-btn" x-on:click="numpadSet(Math.ceil(grandTotal/10)*10)" x-text="Math.ceil(grandTotal/10)*10"></button>
                <button class="numpad-quick-btn" x-on:click="numpadSet(Math.ceil(grandTotal/50)*50)" x-text="Math.ceil(grandTotal/50)*50"></button>
                <button class="numpad-quick-btn" x-on:click="numpadSet(Math.ceil(grandTotal/100)*100)" x-text="Math.ceil(grandTotal/100)*100"></button>
                <button class="numpad-quick-btn" x-on:click="numpadSet(Math.ceil(grandTotal/500)*500)" x-text="Math.ceil(grandTotal/500)*500"></button>
            </div>
            <div class="numpad-grid">
                <template x-for="k in ['7','8','9','4','5','6','1','2','3','.',0,'']">
                    <button class="numpad-key" :class="k==='' ? 'key-del' : ''" x-on:click="numpadKey(k)" x-text="k==='' ? '⌫' : k"></button>
                </template>
                <button class="numpad-key key-clear" x-on:click="numpadDisplay=''" style="grid-column:span 1;">Clear</button>
                <button class="numpad-key key-confirm" x-on:click="numpadConfirm()" style="grid-column:span 2;">Confirm</button>
            </div>
        </div>
    </div>

    {{-- Item Discount Modal --}}
    <div class="numpad-overlay" :class="showItemDiscount ? 'open' : ''" x-on:click.self="showItemDiscount = false">
        <div class="numpad-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <span style="font-weight:500; font-size:15px; color:var(--color-text);">Item discount</span>
                    <div style="font-size:12px; color:var(--color-muted); margin-top:2px; max-width:210px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" x-text="itemDiscountTarget ? itemDiscountTarget.name : ''"></div>
                </div>
                <button x-on:click="showItemDiscount = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:inline-flex;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div class="numpad-quick" style="margin-bottom:8px;">
                <button class="numpad-quick-btn" x-on:click="itemDiscountMode = 'flat'; itemDiscountDisplay = ''"
                    :class="itemDiscountMode==='flat' ? 'is-active' : ''">
                    ₹ Flat
                </button>
                <button class="numpad-quick-btn" x-on:click="itemDiscountMode = 'pct'; itemDiscountDisplay = ''"
                    :class="itemDiscountMode==='pct' ? 'is-active' : ''">
                    % Pct
                </button>
                <template x-for="pct in [10, 20, 50]">
                    <button class="numpad-quick-btn"
                        x-on:click="if(itemDiscountMode==='pct'){ itemDiscountDisplay = String(pct); }"
                        :class="itemDiscountMode==='pct' && itemDiscountDisplay == String(pct) ? 'is-active' : ''"
                        :style="itemDiscountMode!=='pct' ? 'opacity:0.35;' : ''"
                        x-text="pct + '%'"></button>
                </template>
            </div>

            <div class="numpad-display">
                <div class="numpad-total" x-text="itemDiscountTarget ? 'Unit: ₹' + itemDiscountTarget.price.toFixed(2) + ' / ' + itemDiscountTarget.unitShortName + ' · Qty: ' + itemDiscountTarget.qty : ''"></div>
                <div class="numpad-amount">
                    <span style="font-size:16px; color:var(--color-muted); vertical-align:middle; margin-right:4px;" x-text="itemDiscountMode === 'flat' ? '₹' : '%'"></span><span x-text="itemDiscountDisplay || '0'"></span>
                </div>
                <div class="numpad-change" x-show="parseFloat(itemDiscountDisplay||0) > 0"
                    x-text="itemDiscountTarget ? 'Net: ₹' + Math.max(0, itemDiscountTarget.price - (itemDiscountMode === 'flat' ? (parseFloat(itemDiscountDisplay||0) / itemDiscountTarget.qty) : (itemDiscountTarget.price * parseFloat(itemDiscountDisplay||0) / 100))).toFixed(2) + ' · Saved ₹' + (itemDiscountMode === 'flat' ? Math.min(parseFloat(itemDiscountDisplay||0), itemDiscountTarget.price * itemDiscountTarget.qty) : (itemDiscountTarget.price * parseFloat(itemDiscountDisplay||0) / 100) * itemDiscountTarget.qty).toFixed(2) : ''">
                </div>
            </div>

            <div class="numpad-grid">
                <template x-for="k in ['7','8','9','4','5','6','1','2','3','.',0,'']">
                    <button class="numpad-key" :class="k==='' ? 'key-del' : ''"
                        x-on:click="discountKey(k)"
                        x-text="k==='' ? '⌫' : k"></button>
                </template>
                <button class="numpad-key key-clear" x-on:click="itemDiscountDisplay = ''" style="grid-column:span 1;">Clear</button>
                <button class="numpad-key key-confirm" x-on:click="applyItemDiscountFromDisplay()" style="grid-column:span 2;">Apply</button>
            </div>
        </div>
    </div>

    {{-- Bill Discount Modal --}}
    <div class="numpad-overlay" :class="showBillDiscount ? 'open' : ''" x-on:click.self="showBillDiscount = false" style="display: none;" x-cloak>
        <div class="numpad-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <span style="font-weight:500; font-size:15px; color:var(--color-text);">Bill discount</span>
                    <div class="mono" style="font-size:12px; color:var(--color-muted); margin-top:2px;" x-text="'Subtotal: ₹' + subtotal.toFixed(2)"></div>
                </div>
                <button x-on:click="showBillDiscount = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:inline-flex;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div class="numpad-quick" style="margin-bottom:8px;">
                <button class="numpad-quick-btn" x-on:click="billDiscountMode = 'flat'; billDiscountDisplay = ''"
                    :class="billDiscountMode==='flat' ? 'is-active' : ''">
                    ₹ Flat
                </button>
                <button class="numpad-quick-btn" x-on:click="billDiscountMode = 'percent'; billDiscountDisplay = ''"
                    :class="billDiscountMode==='percent' ? 'is-active' : ''">
                    % Pct
                </button>
                <template x-for="pct in [5, 10, 15, 20]">
                    <button class="numpad-quick-btn"
                        x-on:click="if(billDiscountMode==='percent'){ billDiscountDisplay = String(pct); }"
                        :class="billDiscountMode==='percent' && billDiscountDisplay == String(pct) ? 'is-active' : ''"
                        :style="billDiscountMode!=='percent' ? 'opacity:0.35;' : ''"
                        x-text="pct + '%'"></button>
                </template>
            </div>

            <div class="numpad-display">
                <div class="numpad-total" x-text="'Subtotal: ₹' + subtotal.toFixed(2)"></div>
                <div class="numpad-amount">
                    <span style="font-size:16px; color:var(--color-muted); vertical-align:middle; margin-right:4px;" x-text="billDiscountMode === 'flat' ? '₹' : '%'"></span><span x-text="billDiscountDisplay || '0'"></span>
                </div>
                <div class="numpad-change" x-show="parseFloat(billDiscountDisplay||0) > 0"
                    x-text="'Net: ₹' + Math.max(0, (subtotal + taxAmount) - (billDiscountMode === 'flat' ? parseFloat(billDiscountDisplay||0) : (subtotal * parseFloat(billDiscountDisplay||0) / 100))).toFixed(2)">
                </div>
            </div>

            <div class="numpad-grid">
                <template x-for="k in ['7','8','9','4','5','6','1','2','3','.',0,'']">
                    <button class="numpad-key" :class="k==='' ? 'key-del' : ''"
                        x-on:click="billDiscountKey(k)"
                        x-text="k==='' ? '⌫' : k"></button>
                </template>
                <button class="numpad-key key-clear" x-on:click="billDiscountDisplay = ''" style="grid-column:span 1;">Clear</button>
                <button class="numpad-key key-confirm" x-on:click="applyBillDiscountFromDisplay()" style="grid-column:span 2;">Apply</button>
            </div>
        </div>
    </div>

    {{-- Product Quantity Modal --}}
    <div class="numpad-overlay" :class="showQtyModal ? 'open' : ''" x-on:click.self="showQtyModal = false" style="display: none;" x-cloak>
        <div class="numpad-box">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                <div>
                    <span style="font-weight:500; font-size:15px; color:var(--color-text);">Quantity & unit</span>
                    <div style="font-size:12px; color:var(--color-muted); margin-top:2px;" x-text="qtyModalProduct ? qtyModalProduct.name : ''"></div>
                </div>
                <button x-on:click="showQtyModal = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:inline-flex;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <template x-if="qtyModalProduct && (qtyModalProduct.conversions && qtyModalProduct.conversions.length > 0)">
                <div style="margin-bottom:10px;">
                    <span style="font-size:12px; color:var(--color-muted); display:block; margin-bottom:6px;">Unit</span>
                    <div style="display:flex; gap:6px;">
                        <button type="button" class="numpad-quick-btn"
                            x-on:click="qtyModalSelectUnit(qtyModalProduct.base_unit_id)"
                            :class="qtyModalUnitId === qtyModalProduct.base_unit_id ? 'is-active' : ''"
                            x-text="qtyModalProduct.base_unit_short_name || (qtyModalProduct.base_unit ? qtyModalProduct.base_unit.short_name : '')">
                        </button>
                        <template x-for="c in qtyModalProduct.conversions" :key="c.unit_id">
                            <button type="button" class="numpad-quick-btn"
                                x-on:click="qtyModalSelectUnit(c.unit_id)"
                                :class="qtyModalUnitId === c.unit_id ? 'is-active' : ''"
                                x-text="c.short_name">
                            </button>
                        </template>
                    </div>
                </div>
            </template>

            <div style="margin-bottom:6px;">
                <span style="font-size:12px; color:var(--color-muted);">Presets</span>
            </div>
            <div class="numpad-quick" style="margin-bottom:10px;">
                <template x-for="q in qtyPresets" :key="q">
                    <button type="button" class="numpad-quick-btn"
                        x-on:click="qtyModalDisplay = String(q)"
                        :class="parseFloat(qtyModalDisplay||0) === q ? 'is-active' : ''"
                        x-text="q"></button>
                </template>
            </div>

            <div class="numpad-display">
                <div class="numpad-total" x-text="qtyModalProduct ? '₹' + qtyModalUnitPrice().toFixed(2) + ' / ' + qtyModalUnitShortName() + ' · Stock ' + qtyModalStock().toFixed(2) : ''"></div>
                <div class="numpad-amount">
                    <span x-text="qtyModalDisplay || '0'"></span> <span style="font-size:13px; color:var(--color-muted);" x-text="qtyModalUnitShortName()"></span>
                </div>
                <div class="numpad-change" x-show="parseFloat(qtyModalDisplay||0) > 0"
                    x-text="'Subtotal: ₹' + (qtyModalSubtotal()).toFixed(2)">
                </div>
            </div>

            <div class="numpad-grid">
                <template x-for="k in ['7','8','9','4','5','6','1','2','3','.',0,'']">
                    <button class="numpad-key" :class="k==='' ? 'key-del' : ''"
                        x-on:click="qtyModalKey(k)"
                        x-text="k==='' ? '⌫' : k"></button>
                </template>
                <button class="numpad-key key-clear" x-on:click="qtyModalDisplay = ''" style="grid-column:span 1;">Clear</button>
                <button class="numpad-key key-confirm" x-on:click="applyQtyModal()" style="grid-column:span 2;">Apply</button>
            </div>
        </div>
    </div>




    {{-- Receipt Print Modal --}}
    <div x-show="showReceipt" x-transition class="modal-overlay" style="z-index:2100; display: none;" x-cloak>
        <div class="modal-box" style="max-width:380px; font-family:var(--font-mono); color:#1f1b16; background:#fdfbf7; padding:20px; border-radius:12px;" id="print-receipt">
            <div style="text-align:center; border-bottom:1px dashed rgba(31,27,22,0.25); padding-bottom:12px; margin-bottom:12px;">
                <div style="font-size:18px; font-weight:600;" x-text="business.shop_name"></div>
                <div style="font-size:12px; color:#5e554a;" x-text="business.address"></div>
                <div style="font-size:12px; color:#5e554a;" x-text="'Ph: ' + business.phone"></div>
                <template x-if="business.gstin && business.show_gstin">
                    <div style="font-size:11px; font-weight:500; margin-top:4px; color:#047857;" x-text="'GSTIN ' + business.gstin"></div>
                </template>
                <div style="border-top:1px dashed rgba(31,27,22,0.25); margin-top:8px; padding-top:8px; font-size:12px;">
                    <div x-text="'Receipt ' + receiptNo"></div>
                    <div style="color:#7b7266;" x-text="receiptDate"></div>
                </div>
            </div>

            {{-- Items --}}
            <div style="font-size:12px; margin-bottom:12px; font-variant-numeric:tabular-nums;">
                <div style="display:flex; justify-content:space-between; font-weight:600; border-bottom:1px solid rgba(31,27,22,0.2); padding-bottom:4px; margin-bottom:6px;">
                    <span style="flex:1;">Item</span>
                    <span style="width:64px; text-align:right;">Qty</span>
                    <span style="width:80px; text-align:right;">Total</span>
                </div>
                <template x-for="item in lastCart" :key="item.id">
                    <div style="margin-bottom:6px;">
                        <div style="display:flex; justify-content:space-between; font-weight:500;">
                            <span style="flex:1;" x-text="item.name"></span>
                            <span style="width:64px; text-align:right;" x-text="item.qty + ' ' + item.unitShortName"></span>
                            <span style="width:80px; text-align:right;" x-text="'₹' + itemTotalPrice(item).toFixed(2)"></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:11px; color:#5e554a;">
                            <span x-text="'Base ₹' + item.price.toFixed(2)"></span>
                            <template x-if="item.itemDiscount > 0">
                                <span x-text="'Disc −₹' + (item.itemDiscount * item.qty).toFixed(2)"></span>
                            </template>
                            <template x-if="item.taxRate > 0">
                                <span x-text="'GST ' + item.taxRate + '% (₹' + itemTax(item).toFixed(2) + ')'"></span>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Summary Totals --}}
            <div style="border-top:1px dashed rgba(31,27,22,0.25); padding-top:8px; font-size:12px; display:grid; gap:4px; font-variant-numeric:tabular-nums;">
                <div style="display:flex; justify-content:space-between;"><span>Subtotal</span><span x-text="'₹' + lastSubtotal.toFixed(2)"></span></div>
                <div style="display:flex; justify-content:space-between;"><span>Tax (GST)</span><span x-text="'₹' + lastTax.toFixed(2)"></span></div>
                <template x-if="lastDiscount > 0">
                    <div style="display:flex; justify-content:space-between;"><span>Bill discount</span><span x-text="'−₹' + lastDiscount.toFixed(2)"></span></div>
                </template>
                <div style="display:flex; justify-content:space-between; font-weight:600; font-size:15px; border-top:1px solid rgba(31,27,22,0.25); padding-top:6px; margin-top:4px;">
                    <span>Total</span>
                    <span x-text="'₹' + lastTotal.toFixed(2)"></span>
                </div>
            </div>

            {{-- Payment info --}}
            <div style="border-top:1px dashed rgba(31,27,22,0.25); margin-top:8px; padding-top:8px; font-size:12px;">
                <div style="display:flex; justify-content:space-between;">
                    <span>Payment method</span>
                    <span style="font-weight:500; text-transform:capitalize;" x-text="lastPayment.replace('_', ' ')"></span>
                </div>
                <template x-if="lastPayment === 'cash'">
                    <div style="display:flex; justify-content:space-between;">
                        <span>Cash tendered</span>
                        <span x-text="'₹' + lastCashTendered.toFixed(2)"></span>
                    </div>
                    <div style="display:flex; justify-content:space-between; font-weight:600;">
                        <span>Change given</span>
                        <span x-text="'₹' + lastChange.toFixed(2)"></span>
                    </div>
                </template>
                <template x-if="lastPayment === 'split'">
                    <div style="display:flex; justify-content:space-between;">
                        <span>Cash paid</span>
                        <span x-text="'₹' + lastSplitCash.toFixed(2)"></span>
                    </div>
                    <div style="display:flex; justify-content:space-between;">
                        <span>Digital paid</span>
                        <span x-text="'₹' + lastSplitDigital.toFixed(2)"></span>
                    </div>
                </template>
                <template x-if="lastCustomer">
                    <div style="border-top:1px dashed rgba(31,27,22,0.25); margin-top:6px; padding-top:6px; font-size:11px;">
                        <div x-text="'Customer: ' + lastCustomer.name"></div>
                        <template x-if="lastPayment === 'on_account'">
                            <div style="font-weight:500; color:#dc2626;" x-text="'Added to customer ledger'"></div>
                        </template>
                        <template x-if="business.enable_loyalty">
                            <div style="margin-top:4px; border-top:1px dotted rgba(31,27,22,0.25); padding-top:4px; display:grid; gap:2px;">
                                <template x-if="lastLoyaltyPointsEarned > 0">
                                    <div style="display:flex; justify-content:space-between;">
                                        <span>Points earned</span>
                                        <span x-text="lastLoyaltyPointsEarned.toFixed(2) + ' pts'"></span>
                                    </div>
                                </template>
                                <template x-if="lastLoyaltyPointsRedeemed > 0">
                                    <div style="display:flex; justify-content:space-between;">
                                        <span>Points redeemed</span>
                                        <span x-text="lastLoyaltyPointsRedeemed.toFixed(2) + ' pts'"></span>
                                    </div>
                                </template>
                                <div style="display:flex; justify-content:space-between; font-weight:600;">
                                    <span>New balance</span>
                                    <span x-text="lastCustomerNewPoints.toFixed(2) + ' pts'"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div style="text-align:center; border-top:1px dashed rgba(31,27,22,0.25); margin-top:12px; padding-top:12px; font-size:11px; color:#5e554a;">
                <div x-text="business.footer"></div>
                <div style="font-size:10px; color:#7b7266; margin-top:4px;">FastPOS</div>
            </div>

            <div class="no-print" style="display:flex; gap:6px; margin-top:16px; font-family:var(--font-sans);">
                <button x-on:click="showReceipt = false" style="flex:1; height:34px; background:#e5e2db; color:#1f1b16; border:none; border-radius:6px; cursor:pointer; font-weight:500; font-size:12px; font-family:inherit;">Close</button>
                <button x-on:click="openDigitalModal()" style="flex:1.2; height:34px; background:#047857; color:#ffffff; border:none; border-radius:6px; cursor:pointer; font-weight:500; font-size:12px; font-family:inherit;">Digital</button>
                <button x-on:click="window.print()" style="flex:1; height:34px; background:#1f1b16; color:#ffffff; border:none; border-radius:6px; cursor:pointer; font-weight:500; font-size:12px; font-family:inherit;">Print</button>
            </div>
        </div>
    </div>

    {{-- Digital Receipt & QR Code Modal Overlay --}}
    <div x-show="showDigitalModal" x-transition class="modal-overlay" style="z-index:2200;" x-cloak>
        <div class="modal-box" style="max-width:380px; text-align:center;" @click.away="showDigitalModal = false">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--color-border); padding-bottom:0.75rem; margin-bottom:1rem;">
                <h3 style="margin:0; font-weight:600; font-size:1rem; color:var(--color-text); display:flex; align-items:center; gap:0.45rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-accent-text);"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3z"/><path d="M17 17h4v4h-4z"/><path d="M14 20h1"/></svg>
                    Digital receipt
                </h3>
                <button type="button" x-on:click="showDigitalModal = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:flex; align-items:center;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <div style="display:flex; flex-direction:column; gap:1rem;">
                <div style="display:flex; flex-direction:column; gap:0.5rem; background:var(--color-surface2); border:1px solid var(--color-border); border-radius:6px; padding:1rem; align-items:center;">
                    <a :href="generatedReceiptUrl" target="_blank" class="mono" style="color:var(--color-accent-text); text-decoration:underline; font-size:0.72rem; text-overflow:ellipsis; overflow:hidden; white-space:nowrap; max-width:100%; text-align:center;" x-text="generatedReceiptUrl"></a>
                </div>

                <div style="display:flex; flex-direction:column; gap:0.35rem; text-align:left;">
                    <label class="form-label" style="margin:0;">WhatsApp phone</label>
                    <div style="position:relative;">
                        <input type="text" x-model="whatsappPhone" placeholder="9876543210"
                            class="form-input mono"
                            style="padding-left:2.2rem;"
                            x-on:keydown.enter.prevent="sendReceiptViaWhatsapp()">
                        <span style="position:absolute; left:0.75rem; top:50%; transform:translateY(-50%); color:var(--color-muted); display:flex; align-items:center;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        </span>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:0.5rem;">
                    <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
                        <button type="button" x-on:click="sendReceiptViaWhatsapp()" :disabled="!whatsappPhone"
                            class="btn btn-accent"
                            style="flex:1.2; min-width:130px; justify-content:center;"
                            :style="{ opacity: !whatsappPhone ? '0.5' : '1', cursor: !whatsappPhone ? 'not-allowed' : 'pointer' }">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                            WhatsApp
                        </button>

                        {{-- Alpine invokes function-valued expressions. Only return a boolean here. --}}
                        <template x-if="typeof navigator.share === 'function'">
                            <button type="button" x-on:click="shareReceipt()" class="btn btn-ghost" style="flex:1; min-width:80px; justify-content:center;">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                Share
                            </button>
                        </template>

                        <button type="button" x-on:click="copyReceiptLink()" class="btn btn-ghost" style="flex:1; min-width:95px; justify-content:center;">
                            <svg x-show="!whatsappCopied" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            <span x-text="whatsappCopied ? 'Copied' : 'Copy link'"></span>
                        </button>
                    </div>

                    <span role="status" x-show="receiptShareMessage" x-text="receiptShareMessage"></span>
                    <button type="button" x-on:click="showDigitalModal = false" class="btn btn-ghost" style="width:100%; justify-content:center;">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Quick Add Customer Modal --}}
    <div x-show="showAddCustomer" x-transition class="modal-overlay" style="z-index:2100; display:none;" x-cloak>
        <div class="modal-box" style="max-width:360px;">
            <h3 class="modal-title" style="display:flex; align-items:center; gap:0.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-accent-text);"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                Add customer
            </h3>
            <div style="display:grid; gap:0.875rem; margin-bottom:1.25rem;">
                <div>
                    <label class="form-label">Full name</label>
                    <input type="text" x-model="newCustomerName" placeholder="Rahul Kumar" class="form-input">
                </div>
                <div>
                    <label class="form-label">Phone number</label>
                    <input type="text" x-model="newCustomerPhone" placeholder="9876543210" class="form-input mono">
                </div>
            </div>
            <div style="display:flex; gap:0.5rem;">
                <button type="button" x-on:click="showAddCustomer = false" class="btn btn-ghost" style="flex:1; justify-content:center;">Cancel</button>
                <button type="button" x-on:click="submitNewCustomer()" class="btn btn-accent" style="flex:1; justify-content:center;">Save customer</button>
            </div>
        </div>
    </div>

    {{-- Held Bills List Modal --}}
    <div x-show="showHeldBillsModal" x-transition class="modal-overlay" style="z-index:2100; display:none;" x-on:click.self="showHeldBillsModal = false" x-cloak>
        <div class="modal-box" style="max-width:500px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem; padding-bottom:0.75rem; border-bottom:1px solid var(--color-border);">
                <h3 style="margin:0; color:var(--color-text); font-weight:600; font-size:1rem; display:flex; align-items:center; gap:0.5rem;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--color-warning);"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg>
                    Held bills
                </h3>
                <button type="button" x-on:click="showHeldBillsModal = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:flex; align-items:center;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <div style="max-height:300px; overflow-y:auto; display:grid; gap:0.625rem;">
                <template x-for="bill in heldBills" :key="bill.id">
                    <div style="background:var(--color-surface2); border:1px solid var(--color-border); border-radius:6px; padding:0.75rem; display:flex; justify-content:space-between; align-items:center; gap:1rem;">
                        <div style="display:flex; flex-direction:column; gap:0.2rem; min-width:0;">
                            <span style="font-weight:600; color:var(--color-text); font-size:0.875rem;" x-text="bill.note"></span>
                            <div class="mono" style="display:flex; gap:0.5rem; font-size:0.75rem; color:var(--color-muted);">
                                <span x-text="new Date(bill.timestamp).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})"></span>
                                <span>/</span>
                                <span x-text="bill.cart.length + (bill.cart.length === 1 ? ' item' : ' items')"></span>
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:0.5rem;">
                            <button type="button" x-on:click="resumeBill(bill.id)" class="btn btn-accent btn-sm">
                                Resume
                            </button>
                            <button type="button" x-on:click="deleteHeldBill(bill.id)" class="btn btn-danger btn-sm" style="padding:0.35rem 0.5rem;" title="Discard held bill" aria-label="Discard held bill">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>
                </template>
                <template x-if="heldBills.length === 0">
                    <div style="text-align:center; padding:2rem; color:var(--color-muted); font-size:0.875rem;">
                        No bills on hold
                    </div>
                </template>
            </div>

            <div style="margin-top:1rem; text-align:right;">
                <button type="button" x-on:click="showHeldBillsModal = false" class="btn btn-ghost">Close</button>
            </div>
        </div>
    </div>

    {{-- Cart Details Modal --}}
    <div x-show="showCartModal" x-transition class="modal-overlay" style="z-index:2100; display:none;" x-on:click.self="showCartModal = false" x-cloak>
        <div class="modal-box" style="max-width:580px; padding:0.75rem; max-height:90vh; display:flex; flex-direction:column;">
            {{-- Header --}}
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.5rem; flex-shrink:0; padding:0 0.25rem;">
                <h3 style="margin:0; color:var(--color-text); font-weight:600; font-size:0.95rem; display:flex; align-items:center; gap:0.4rem;">
                    Current ticket
                    <span class="badge mono" style="background:var(--color-surface2); color:var(--color-text-secondary); border:1px solid var(--color-border);" x-text="cart.length"></span>
                </h3>
                <button type="button" x-on:click="showCartModal = false" style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:4px; display:flex; align-items:center;" aria-label="Close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            {{-- Items List --}}
            <div x-ref="cartModalScroll" style="flex:1; overflow-y:auto; min-height:0; max-height:60vh; border-top:1px solid var(--color-border); border-bottom:1px solid var(--color-border);" class="cart-modal-scroll">
                <template x-if="cart.length === 0">
                    <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; padding:1.5rem; color:var(--color-muted);">
                        <p style="margin:0; font-size:0.8125rem; font-weight:500;">Cart is empty</p>
                    </div>
                </template>

                {{-- Table Header --}}
                <div style="display:grid; grid-template-columns:minmax(120px,1fr) 134px 90px 34px; gap:0; padding:0.35rem 0.25rem; background:var(--color-surface2); border-bottom:1px solid var(--color-border); position:sticky; top:0; z-index:2; font-size:0.75rem; font-weight:500; color:var(--color-muted);">
                    <span style="padding:0 0.15rem;">Item</span>
                    <span style="text-align:center;">Qty / disc</span>
                    <span style="text-align:right;">Total</span>
                    <span></span>
                </div>

                {{-- Table Rows --}}
                <template x-for="(item, idx) in cart" :key="item.id">
                    <div style="display:grid; grid-template-columns:minmax(120px,1fr) 134px 90px 34px; gap:0; align-items:center; padding:0.35rem 0.25rem; border-bottom:1px solid var(--color-border); transition:background 0.1s var(--ease-out);"
                         x-on:mouseenter="$el.style.background='var(--color-row-hover)'" x-on:mouseleave="$el.style.background='transparent'">

                        <div style="min-width:0; padding-right:0.25rem; display:flex; flex-direction:column; justify-content:center;">
                            <div style="font-weight:500; color:var(--color-text); font-size:0.8125rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; line-height:1.25;" x-text="item.name"></div>
                            <div class="mono" style="font-size:0.68rem; color:var(--color-muted); line-height:1.25; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                <span x-text="item.category || 'General'"></span>
                                <span x-text="' / ₹' + item.price.toFixed(2) + '/' + item.unitShortName"></span>
                            </div>
                        </div>

                        <div style="display:flex; align-items:center; justify-content:center; gap:6px;">
                            <div style="display:flex; align-items:center; justify-content:center; gap:0.2rem;">
                                <button type="button" x-on:click="changeQty(idx, -1)" x-on:mousedown.stop x-on:touchstart.stop class="qty-stepper-btn">−</button>
                                <button type="button" x-on:click="openQtyNumpad(item, idx)" x-on:mousedown.stop x-on:touchstart.stop class="qty-value-btn">
                                    <span x-text="item.qty"></span>
                                </button>
                                <button type="button" x-on:click="changeQty(idx, 1)" x-on:mousedown.stop x-on:touchstart.stop class="qty-stepper-btn">+</button>
                            </div>
                            <button type="button" x-on:click="openItemDiscount(idx)" x-on:mousedown.stop x-on:touchstart.stop
                                class="mono"
                                :style="item.itemDiscount > 0 ? 'padding:0 0.3rem; border-radius:4px; font-size:0.68rem; line-height:1; font-weight:500; background:rgba(245,158,11,0.14); color:var(--color-warning); border:1px solid rgba(245,158,11,0.35); cursor:pointer; height:26px; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;' : 'width:26px; height:26px; border-radius:4px; font-size:0.75rem; font-weight:500; background:var(--color-surface2); color:var(--color-muted); border:1px solid var(--color-border); cursor:pointer; display:inline-flex; align-items:center; justify-content:center; line-height:1; flex-shrink:0;'"
                                title="Item discount">
                                <template x-if="item.itemDiscount <= 0">
                                    <span>%</span>
                                </template>
                                <template x-if="item.itemDiscount > 0">
                                    <span x-text="'−' + (item.itemDiscount * item.qty).toFixed(0)"></span>
                                </template>
                            </button>
                        </div>

                        <div class="mono tabular" style="font-weight:500; color:var(--color-text); font-size:0.78rem; text-align:right; padding-right:0.2rem; line-height:1.25; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" x-text="'₹' + itemTotalPrice(item).toFixed(2)"></div>

                        <div style="display:flex; justify-content:center;">
                            <button type="button" x-on:click="removeItem(idx)" x-on:mousedown.stop x-on:touchstart.stop
                                style="background:none; border:none; color:var(--color-muted); cursor:pointer; padding:0; display:flex; align-items:center; justify-content:center; border-radius:4px; width:26px; height:26px;"
                                x-on:mouseenter="$el.style.color='var(--color-danger)'; $el.style.background='rgba(239,68,68,0.1)'" x-on:mouseleave="$el.style.color='var(--color-muted)'; $el.style.background='transparent'"
                                aria-label="Remove item">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Totals + Actions --}}
            <div style="flex-shrink:0; padding-top:0.5rem; margin-top:0.25rem; display:grid; gap:0.25rem;">
                <div style="display:flex; justify-content:space-between; color:var(--color-muted); font-size:0.78rem; line-height:1.3;">
                    <span>Subtotal</span>
                    <span class="mono tabular" x-text="'₹' + subtotal.toFixed(2)"></span>
                </div>
                <div style="display:flex; justify-content:space-between; color:var(--color-muted); font-size:0.78rem; line-height:1.3;">
                    <span>GST</span>
                    <span class="mono tabular" x-text="'₹' + taxAmount.toFixed(2)"></span>
                </div>
                <template x-if="discountValue > 0">
                    <div style="display:flex; justify-content:space-between; color:var(--color-warning); font-size:0.78rem; line-height:1.3;">
                        <span>Discount</span>
                        <span class="mono tabular" x-text="'−₹' + discount.toFixed(2)"></span>
                    </div>
                </template>
                <div style="display:flex; justify-content:space-between; font-weight:600; font-size:0.95rem; color:var(--color-text); border-top:1px solid var(--color-border); padding-top:0.4rem; margin-top:0.1rem; line-height:1.3;">
                    <span>Total</span>
                    <span class="mono tabular" x-text="'₹' + grandTotal.toFixed(2)"></span>
                </div>

                {{-- Payment Method Selection in Cart Modal --}}
                <div style="border-top:1px solid var(--color-border); padding-top:0.5rem; margin-top:0.25rem; display:grid; gap:0.4rem;">
                    <div style="font-size:0.75rem; font-weight:500; color:var(--color-muted);">Payment method</div>
                    <div class="payment-selector-grid" style="grid-template-columns: repeat(5, 1fr); gap:0.25rem;">
                        <template x-for="method in ['cash','card','upi','split','on_account']" :key="method">
                            <button type="button" x-on:click="selectPaymentMethod(method)"
                                class="pay-method-btn"
                                :class="{
                                    'is-active': paymentMethod === method,
                                    'is-disabled-hint': method === 'on_account' && !selectedCustomer && paymentMethod !== method
                                }"
                                :title="method==='on_account' && !selectedCustomer ? 'Select a customer to buy on-account' : ''">
                                <span x-text="method.replace('_', ' ')"></span>
                            </button>
                        </template>
                    </div>

                    {{-- Cash Tendered for Modal --}}
                    <div x-show="paymentMethod === 'cash'" class="cash-tendered-container" style="margin-top:0.2rem;">
                        <button type="button" x-on:click="openNumpad()" class="cash-tendered-btn" style="padding:0.45rem 0.65rem;">
                            <div style="text-align:left;">
                                <div style="font-size:0.68rem; color:var(--color-muted); font-weight:500;">Cash tendered</div>
                                <div class="mono tabular" style="font-size:0.95rem; font-weight:600; color:var(--color-text);" x-text="'₹ ' + cashTendered.toFixed(2)"></div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:0.68rem; color:var(--color-muted); font-weight:500;">Change</div>
                                <div class="mono tabular" style="font-size:0.95rem; font-weight:600; color:var(--color-accent-text);" x-text="'₹ ' + changeDue.toFixed(2)"></div>
                            </div>
                        </button>
                    </div>

                    {{-- Split Payment inputs for Modal --}}
                    <div x-show="paymentMethod === 'split'" class="split-payment-box" style="margin-top:0.2rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <label class="form-label" style="margin:0; font-size:0.72rem;">Cash portion (₹)</label>
                            <input type="number" x-model.number="splitCash" x-on:input="recalcSplit('cash')" min="0" step="1" class="form-input mono" style="width:100px; padding:0.25rem 0.45rem; text-align:right; font-size:0.78rem;">
                        </div>
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <label class="form-label" style="margin:0; font-size:0.72rem;">Digital portion (₹)</label>
                            <input type="number" x-model.number="splitDigital" x-on:input="recalcSplit('digital')" min="0" step="1" class="form-input mono" style="width:100px; padding:0.25rem 0.45rem; text-align:right; font-size:0.78rem;">
                        </div>
                        <div x-show="splitCash + splitDigital !== grandTotal" style="color:var(--color-danger); font-size:0.72rem; text-align:center; font-weight:500;">
                            Sum (₹<span x-text="(splitCash + splitDigital).toFixed(2)"></span>) must equal total (₹<span x-text="grandTotal.toFixed(2)"></span>)
                        </div>
                    </div>
                </div>

                <div style="display:flex; gap:0.5rem; margin-top:0.4rem;">
                    <button type="button" x-on:click="showCartModal = false" class="btn btn-ghost" style="flex:1; justify-content:center;">Close</button>
                    <button type="button"
                        x-on:click="checkout()"
                        :disabled="cart.length === 0 || processing || (paymentMethod === 'split' && splitCash + splitDigital !== grandTotal)"
                        class="btn btn-accent"
                        style="flex:1; justify-content:center;"
                        :style="cart.length === 0 || (paymentMethod === 'split' && splitCash + splitDigital !== grandTotal) ? 'opacity:0.45;cursor:not-allowed;flex:1;justify-content:center;' : 'flex:1;justify-content:center;'">
                        <span x-show="!processing" style="display:inline-flex; align-items:center; gap:0.4rem;">Checkout <span class="kbd">F8</span></span>
                        <span x-show="processing">Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    {{-- Alpine.js --}}
    <script>
function posApp(catalog, business) {
    // Only share parked carts between operators at the same store.
    const billKey = @js(session('demo_id') ? 'demo_bills_'.session('demo_id') : 'fastpos_held_bills_store_'.auth()->user()->store_id);
    const billStorage = () => @js(session()->has('demo_id')) ? sessionStorage : localStorage;

    return {
        catalog: catalog,
        business: business,
        barcodeQuery: '',
        filterCat: 0,
        activeTab: 'products',

        // Customer ledger
        customerQuery: '',
        customerResults: [],
        customerFocusedIndex: -1,
        selectedCustomer: null,
        showAddCustomer: false,
        newCustomerName: '',
        newCustomerPhone: '',

        // Loyalty points redemption details
        redeemPoints: false,
        pointsToRedeem: 0,

        // Cart details
        cart: [],
        cartGrouped: false,
        footerCollapsed: false,
        discountValue: 0,
        discountType: 'flat',
        get discount() {
            if (this.discountType === 'percent') {
                const val = parseFloat(this.discountValue) || 0;
                return parseFloat(((this.subtotal * val) / 100).toFixed(2));
            }
            return parseFloat(this.discountValue) || 0;
        },
        set discount(val) {
            this.discountValue = val;
            this.discountType = 'flat';
        },
        paymentMethod: 'cash',
        cashTendered: 0,
        splitCash: 0,
        splitDigital: 0,
        processing: false,

        // Numpad modal
        showNumpad: false,
        numpadDisplay: '',

        showItemDiscount: false,
        itemDiscountIdx: null,
        itemDiscountTarget: null,
        itemDiscountMode: 'flat',
        itemDiscountValue: 0,
        itemDiscountDisplay: '',

        // Bill discount modal
        showBillDiscount: false,
        billDiscountMode: 'flat',
        billDiscountDisplay: '',

        // Product Quantity Modal & Long Press (Hold) state
        showQtyModal: false,
        qtyModalProduct: null,
        qtyModalDisplay: '',
        qtyModalCartIdx: null,
        qtyModalUnitId: null,
        barcodeQuery: '',
        filterCat: 0,
        activeTab: 'products',

        // Customer ledger
        customerQuery: '',
        customerResults: [],
        customerFocusedIndex: -1,
        selectedCustomer: null,
        showAddCustomer: false,
        newCustomerName: '',
        newCustomerPhone: '',

        // Loyalty points redemption details
        redeemPoints: false,
        pointsToRedeem: 0,

        // Cart details
        cart: [],
        cartGrouped: false,
        footerCollapsed: false,
        discountValue: 0,
        discountType: 'flat',
        get discount() {
            if (this.discountType === 'percent') {
                const val = parseFloat(this.discountValue) || 0;
                return parseFloat(((this.subtotal * val) / 100).toFixed(2));
            }
            return parseFloat(this.discountValue) || 0;
        },
        set discount(val) {
            this.discountValue = val;
            this.discountType = 'flat';
        },
        paymentMethod: 'cash',
        cashTendered: 0,
        splitCash: 0,
        splitDigital: 0,
        processing: false,

        // Numpad modal
        showNumpad: false,
        numpadDisplay: '',

        showItemDiscount: false,
        itemDiscountIdx: null,
        itemDiscountTarget: null,
        itemDiscountMode: 'flat',   // 'flat' | 'pct'
        itemDiscountValue: 0,
        itemDiscountDisplay: '',

        // Bill discount modal
        showBillDiscount: false,
        billDiscountMode: 'flat', // 'flat' | 'percent'
        billDiscountDisplay: '',

        // Product Quantity Modal & Long Press (Hold) state
        showQtyModal: false,
        qtyModalProduct: null,
        qtyModalDisplay: '',
        qtyModalCartIdx: null,
        qtyModalUnitId: null,
        holdTimer: null,
        isHolding: false,

        // Hold Bill feature state
        heldBills: [],
        showHeldBillsModal: false,
        showCartModal: false,

        // Print modal cache
        showReceipt: false,
        lastCart: [],
        lastSubtotal: 0,
        lastTax: 0,
        lastDiscount: 0,
        lastTotal: 0,
        lastPayment: '',
        lastCashTendered: 0,
        lastChange: 0,
        lastSplitCash: 0,
        lastSplitDigital: 0,
        lastCustomer: null,
        receiptNo: '',
        receiptDate: '',
        lastLoyaltyPointsEarned: 0,
        lastLoyaltyPointsRedeemed: 0,
        lastLoyaltyPointsRedeemedAmount: 0,
        lastCustomerNewPoints: 0,

        // WhatsApp & Digital Receipt state
        showWhatsappForm: false,
        showDigitalModal: false,
        digitalLoading: false,
        whatsappPhone: '',
        whatsappLoading: false,
        generatedReceiptUrl: '',
        receiptShareMessage: '',
        whatsappCopied: false,

        init() {
            this.$watch('grandTotal', (val) => {
                if (this.paymentMethod === 'cash') {
                    this.cashTendered = Math.ceil(val / 10) * 10;
                } else if (this.paymentMethod === 'split') {
                    this.splitCash = Math.floor(val);
                    this.splitDigital = parseFloat((val - this.splitCash).toFixed(2));
                }
            });

            // Load held bills for this store
            try {
                const saved = billStorage().getItem(billKey);
                this.heldBills = saved ? JSON.parse(saved) : [];
            } catch (e) {
                this.heldBills = [];
            }

            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        get filteredProducts() {
            const q = this.barcodeQuery.trim().toLowerCase();
            return this.catalog.filter(p => {
                const matchCat = this.filterCat === 0 || p.category_id === this.filterCat;
                const matchQ   = !q
                    || p.name.toLowerCase().includes(q)
                    || p.sku.toLowerCase().includes(q)
                    || p.barcode.toLowerCase().includes(q);
                return matchCat && matchQ;
            });
        },

        // Helper calculations per item
        itemTotalPrice(item) {
            const base = (item.price - item.itemDiscount) * item.qty;
            const tax = base * (item.taxRate / 100);
            return parseFloat((base + tax).toFixed(2));
        },

        itemTax(item) {
            const base = (item.price - item.itemDiscount) * item.qty;
            return parseFloat((base * (item.taxRate / 100)).toFixed(2));
        },

        // Aggregate calculations
        get subtotal() {
            return this.cart.reduce((sum, item) => sum + (item.price - item.itemDiscount) * item.qty, 0);
        },

        get totalQty() {
            return this.cart.reduce((sum, item) => sum + parseFloat(item.qty), 0);
        },

        get sortedCart() {
            if (this.cartGrouped) {
                return [...this.cart].sort((a, b) => {
                    const catA = (a.category || 'General').toLowerCase();
                    const catB = (b.category || 'General').toLowerCase();
                    if (catA < catB) return -1;
                    if (catA > catB) return 1;
                    return 0;
                });
            }
            return this.cart;
        },

        get taxAmount() {
            return this.cart.reduce((sum, item) => sum + this.itemTax(item), 0);
        },

        get loyaltyDiscountAmount() {
            if (!this.business.enable_loyalty || !this.selectedCustomer || !this.redeemPoints) return 0;
            const points = parseFloat(this.pointsToRedeem) || 0;
            return parseFloat((points * this.business.loyalty_redeem_rate).toFixed(2));
        },

        get maxPointsRedeemable() {
            if (!this.selectedCustomer) return 0;
            const maxPointsForBill = (this.subtotal + this.taxAmount - this.discount) / this.business.loyalty_redeem_rate;
            return Math.min(parseFloat(this.selectedCustomer.loyalty_points) || 0, maxPointsForBill);
        },

        get calculatedPointsEarned() {
            if (!this.business.enable_loyalty || !this.selectedCustomer) return 0;
            const baseAmount = this.grandTotal;
            return parseFloat(((baseAmount / 100) * this.business.loyalty_earn_rate).toFixed(2));
        },

        get grandTotal() {
            return Math.max(0, parseFloat((this.subtotal + this.taxAmount - this.discount - this.loyaltyDiscountAmount).toFixed(2)));
        },

        get changeDue() {
            if (this.paymentMethod !== 'cash') return 0;
            return Math.max(0, this.cashTendered - this.grandTotal);
        },

        selectPaymentMethod(method) {
            if (method === 'on_account' && !this.selectedCustomer) {
                alert('Please select or register a customer first to sell On Account (Khata).');
                return;
            }
            this.paymentMethod = method;
            if (method === 'split') {
                this.splitCash = Math.floor(this.grandTotal);
                this.splitDigital = parseFloat((this.grandTotal - this.splitCash).toFixed(2));
            } else if (method === 'cash') {
                this.cashTendered = Math.ceil(this.grandTotal / 10) * 10;
            }
        },

        recalcSplit(trigger) {
            const tot = this.grandTotal;
            if (trigger === 'cash') {
                this.splitDigital = Math.max(0, parseFloat((tot - this.splitCash).toFixed(2)));
            } else {
                this.splitCash = Math.max(0, parseFloat((tot - this.splitDigital).toFixed(2)));
            }
        },

        changeItemUnit(idx, unitId) {
            const item = this.cart[idx];
            unitId = parseInt(unitId);
            
            let factor = 1;
            let operator = 'multiply';
            let unitShortName = item.base_unit_short_name;
            
            if (unitId !== item.base_unit_id) {
                const conv = item.conversions.find(c => c.unit_id === unitId);
                if (conv) {
                    factor = conv.factor;
                    operator = conv.operator;
                    unitShortName = conv.short_name;
                }
            }
            
            const basePrice = item.base_price;
            let newPrice = basePrice;
            if (operator === 'multiply') {
                newPrice = basePrice * factor;
            } else if (operator === 'divide') {
                newPrice = factor !== 0 ? basePrice / factor : 0;
            }
            
            const updatedPrice = parseFloat(newPrice.toFixed(2));
            
            item.price = updatedPrice;
            item.unitId = unitId;
            item.unitShortName = unitShortName;
            this.recalculateItemDiscount(item);
            
            // Re-validate stock for the current quantity
            this.changeQty(idx, 0);
        },

        recalculateItemDiscount(item) {
            if (!item) return;
            const mode = item.itemDiscountMode || 'flat';
            const val = parseFloat(item.itemDiscountValue) || 0;
            if (mode === 'flat') {
                const totalSaved = Math.min(val, item.price * item.qty);
                item.itemDiscount = parseFloat((totalSaved / item.qty).toFixed(4));
            } else {
                item.itemDiscount = parseFloat(((item.price * val) / 100).toFixed(4));
            }
        },

        getItemBaseQty(item) {
            const qty = parseFloat(item.qty) || 0;
            if (item.unitId === item.base_unit_id) {
                return qty;
            }
            const conv = item.conversions.find(c => c.unit_id === item.unitId);
            if (!conv) return qty;
            
            if (conv.operator === 'multiply') {
                return qty * conv.factor;
            } else if (conv.operator === 'divide') {
                return conv.factor !== 0 ? qty / conv.factor : 0;
            }
            return qty;
        },
        
        getItemBaseQtyForDelta(item, delta) {
            const qty = parseFloat(delta) || 0;
            if (item.unitId === item.base_unit_id) {
                return qty;
            }
            const conv = item.conversions.find(c => c.unit_id === item.unitId);
            if (!conv) return qty;
            
            if (conv.operator === 'multiply') {
                return qty * conv.factor;
            } else if (conv.operator === 'divide') {
                return conv.factor !== 0 ? qty / conv.factor : 0;
            }
            return qty;
        },

        addToCart(product) {
            if (this.isHolding) {
                this.isHolding = false;
                return;
            }
            if (product.stock <= 0) { alert('Out of stock!'); return; }
            const existingIdx = this.cart.findIndex(i => i.id === product.id);
            if (existingIdx !== -1) {
                const existing = this.cart[existingIdx];
                const nextBaseQty = this.getItemBaseQty(existing) + this.getItemBaseQtyForDelta(existing, 1);
                if (nextBaseQty > product.stock) { alert('Insufficient stock!'); return; }
                existing.qty++;
                this.recalculateItemDiscount(existing);
                this.cart.splice(existingIdx, 1);
                this.cart.unshift(existing);
            } else {
                this.cart.unshift({
                    id: product.id,
                    name: product.name,
                    category: product.category || 'General',
                    base_price: product.price,
                    price: product.price,
                    qty: 1,
                    unitId: product.base_unit_id,
                    base_unit_id: product.base_unit_id,
                    base_unit_short_name: product.base_unit.short_name,
                    unitShortName: product.base_unit.short_name,
                    conversions: product.conversions,
                    itemDiscountMode: 'flat',
                    itemDiscountValue: 0,
                    itemDiscount: 0,
                    taxRate: product.taxRate,
                    taxName: product.taxName
                });
            }
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        addToCartWithWeight(product, weight) {
            if (this.isHolding) {
                this.isHolding = false;
                return;
            }
            if (product.stock <= 0) { alert('Out of stock!'); return; }

            const existingIdx = this.cart.findIndex(i => i.id === product.id);
            if (existingIdx !== -1) {
                const existing = this.cart[existingIdx];
                const nextBaseQty = this.getItemBaseQty(existing) + weight;
                if (nextBaseQty > product.stock) { alert('Insufficient stock!'); return; }

                let deltaInSelectedUnit = weight;
                if (existing.unitId !== existing.base_unit_id) {
                    const conv = existing.conversions.find(c => c.unit_id === existing.unitId);
                    if (conv) {
                        if (conv.operator === 'multiply') {
                            deltaInSelectedUnit = weight / conv.factor;
                        } else if (conv.operator === 'divide') {
                            deltaInSelectedUnit = weight * conv.factor;
                        }
                    }
                }
                existing.qty = parseFloat((existing.qty + deltaInSelectedUnit).toFixed(3));
                this.recalculateItemDiscount(existing);
                this.cart.splice(existingIdx, 1);
                this.cart.unshift(existing);
            } else {
                if (weight > product.stock) { alert('Insufficient stock!'); return; }

                this.cart.unshift({
                    id: product.id,
                    name: product.name,
                    category: product.category || 'General',
                    base_price: product.price,
                    price: product.price,
                    qty: weight,
                    unitId: product.base_unit_id,
                    base_unit_id: product.base_unit_id,
                    base_unit_short_name: product.base_unit.short_name,
                    unitShortName: product.base_unit.short_name,
                    conversions: product.conversions,
                    itemDiscountMode: 'flat',
                    itemDiscountValue: 0,
                    itemDiscount: 0,
                    taxRate: product.taxRate,
                    taxName: product.taxName
                });
            }
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        scanBarcode() {
            let q = this.barcodeQuery.trim();
            if (!q) return;

            let parsedWeight = null;
            let product = null;

            // Check if it's a weight-embedded barcode (EAN-13, starts with 20-25)
            if (q.length === 13 && /^(20|21|22|23|24|25)/.test(q)) {
                const plu = q.substring(2, 7); // e.g. "00003"
                const weightStr = q.substring(7, 12); // e.g. "00450" (450g)

                // Try to find product by PLU matching
                product = this.catalog.find(p => {
                    const cleanSku = p.sku.replace(/\D/g, '');
                    const cleanBar = p.barcode.replace(/\D/g, '');
                    const numericPlu = String(parseInt(plu, 10));

                    return p.barcode === plu ||
                           p.sku === plu ||
                           p.barcode.endsWith(plu) ||
                           p.sku.endsWith(plu) ||
                           cleanBar === numericPlu ||
                           cleanSku === numericPlu;
                });

                if (product) {
                    const weightVal = parseInt(weightStr, 10); // e.g. 450
                    if (product.base_unit.short_name === 'g' || product.base_unit.short_name === 'ml') {
                        parsedWeight = weightVal;
                    } else if (product.base_unit.short_name === 'kg' || product.base_unit.short_name === 'ltr') {
                        parsedWeight = weightVal / 1000;
                    } else {
                        parsedWeight = weightVal;
                    }
                }
            }

            if (!product) {
                product = this.catalog.find(p => p.barcode === q || p.sku === q);
            }

            if (product) {
                if (parsedWeight !== null) {
                    this.addToCartWithWeight(product, parsedWeight);
                } else {
                    this.addToCart(product);
                }
                this.barcodeQuery = '';
                this.$nextTick(() => this.$refs.barcodeInput.focus());
            } else {
                alert('Product not found for barcode: ' + q);
                this.barcodeQuery = '';
            }
        },

        changeQty(idx, delta) {
            const item = this.cart[idx];
            const newQty = item.qty + delta;
            if (newQty <= 0) { this.removeItem(idx); return; }
            
            const p = this.catalog.find(prod => prod.id === item.id);
            if (p) {
                let baseQty = 0;
                if (item.unitId === item.base_unit_id) {
                    baseQty = newQty;
                } else {
                    const conv = item.conversions.find(c => c.unit_id === item.unitId);
                    if (conv) {
                        if (conv.operator === 'multiply') {
                            baseQty = newQty * conv.factor;
                        } else if (conv.operator === 'divide') {
                            baseQty = conv.factor !== 0 ? newQty / conv.factor : 0;
                        }
                    } else {
                        baseQty = newQty;
                    }
                }
                
                if (baseQty > p.stock) {
                    alert('Insufficient stock!');
                    return;
                }
            }
            item.qty = newQty;
            this.recalculateItemDiscount(item);
        },

        removeItem(idx) { this.cart.splice(idx, 1); },
        clearCart() {
            this.cart = [];
            this.discount = 0;
            this.redeemPoints = false;
            this.pointsToRedeem = 0;
            this.cashTendered = 0;
            this.splitCash = 0;
            this.splitDigital = 0;
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        holdBill() {
            if (this.cart.length === 0) {
                alert('Cart is empty. Nothing to hold.');
                return;
            }
            const defaultNote = this.selectedCustomer ? this.selectedCustomer.name : 'Walk-in Customer';
            const note = prompt('Enter a note for this held bill (optional):', defaultNote);
            if (note === null) return; // cancelled

            const bill = {
                id: Date.now(),
                timestamp: new Date().toISOString(),
                note: note.trim() || ('Bill #' + (this.heldBills.length + 1)),
                cart: JSON.parse(JSON.stringify(this.cart)),
                discount: this.discount,
                selectedCustomer: this.selectedCustomer ? JSON.parse(JSON.stringify(this.selectedCustomer)) : null,
                paymentMethod: this.paymentMethod
            };

            this.heldBills.push(bill);
            billStorage().setItem(billKey, JSON.stringify(this.heldBills));

            this.clearCart();
            this.selectedCustomer = null;
            this.customerQuery = '';
            this.customerResults = [];
            alert('Bill put on hold successfully!');
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        resumeBill(billId) {
            const bill = this.heldBills.find(b => b.id === billId);
            if (!bill) return;

            if (this.cart.length > 0) {
                if (!confirm('This will replace the current active cart. Continue?')) {
                    return;
                }
            }

            this.cart = JSON.parse(JSON.stringify(bill.cart));
            this.cart.forEach(item => {
                if (item.itemDiscountMode === undefined) {
                    item.itemDiscountMode = 'flat';
                    item.itemDiscountValue = (item.itemDiscount || 0) * item.qty;
                }
                if (item.category === undefined) {
                    const p = this.catalog.find(prod => prod.id === item.id);
                    item.category = p ? p.category : 'General';
                }
            });
            this.discount = bill.discount || 0;
            this.selectedCustomer = bill.selectedCustomer ? JSON.parse(JSON.stringify(bill.selectedCustomer)) : null;
            this.paymentMethod = bill.paymentMethod || 'cash';

            this.heldBills = this.heldBills.filter(b => b.id !== billId);
            billStorage().setItem(billKey, JSON.stringify(this.heldBills));
            this.showHeldBillsModal = false;
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        deleteHeldBill(billId) {
            if (!confirm('Are you sure you want to delete this held bill?')) return;
            this.heldBills = this.heldBills.filter(b => b.id !== billId);
            billStorage().setItem(billKey, JSON.stringify(this.heldBills));
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        // Customer lookup using Livewire
        async searchCustomer() {
            const q = this.customerQuery.trim();
            if (q.length < 2) {
                this.customerResults = [];
                this.customerFocusedIndex = -1;
                return;
            }
            this.customerResults = await @this.call('findCustomer', q);
            this.customerFocusedIndex = -1;
        },

        selectCustomer(c) {
            this.selectedCustomer = c;
            this.customerQuery = '';
            this.customerResults = [];
            this.customerFocusedIndex = -1;
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        deselectCustomer() {
            this.selectedCustomer = null;
            this.redeemPoints = false;
            this.pointsToRedeem = 0;
            this.customerFocusedIndex = -1;
            if (this.paymentMethod === 'on_account') {
                this.paymentMethod = 'cash';
            }
            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        async submitNewCustomer() {
            const name = this.newCustomerName.trim();
            const phone = this.newCustomerPhone.trim();
            if (!name) {
                alert('Customer name is required.');
                return;
            }
            try {
                const customer = await @this.call('quickCreateCustomer', name, phone || null);
                this.selectedCustomer = customer;
                this.newCustomerName = '';
                this.newCustomerPhone = '';
                this.showAddCustomer = false;
            } catch (err) {
                alert(err.message || 'Error registering customer.');
            }
        },

        // Item discount helpers
        openItemDiscount(idx) {
            this.itemDiscountIdx = idx;
            this.itemDiscountTarget = this.cart[idx];
            this.itemDiscountMode = this.cart[idx].itemDiscountMode || 'flat';
            this.itemDiscountValue = this.cart[idx].itemDiscountValue || 0;
            this.itemDiscountDisplay = this.itemDiscountValue > 0 ? String(this.itemDiscountValue) : '';
            this.showItemDiscount = true;
        },
        itemDiscountPreviewFlat() {
            if (!this.itemDiscountTarget) return 0;
            if (this.itemDiscountMode === 'flat') {
                return Math.min(this.itemDiscountValue || 0, this.itemDiscountTarget.price * this.itemDiscountTarget.qty);
            }
            return parseFloat(((this.itemDiscountTarget.price * (this.itemDiscountValue || 0)) / 100).toFixed(2)) * this.itemDiscountTarget.qty;
        },
        discountKey(k) {
            if (k === '') { this.itemDiscountDisplay = this.itemDiscountDisplay.slice(0, -1); return; }
            if (k === '.' && this.itemDiscountDisplay.includes('.')) return;
            if (this.itemDiscountDisplay.length >= 6) return;
            if (this.itemDiscountDisplay === '' && k === '0') { this.itemDiscountDisplay = '0'; return; }
            this.itemDiscountDisplay += String(k);
        },
        applyItemDiscountFromDisplay() {
            if (this.itemDiscountIdx === null) return;
            const val = parseFloat(this.itemDiscountDisplay || '0') || 0;
            this.itemDiscountValue = val;
            this.cart[this.itemDiscountIdx].itemDiscountMode = this.itemDiscountMode;
            this.cart[this.itemDiscountIdx].itemDiscountValue = val;
            this.recalculateItemDiscount(this.cart[this.itemDiscountIdx]);
            this.showItemDiscount = false;
        },
        applyItemDiscount() {
            if (this.itemDiscountIdx === null) return;
            const val = parseFloat(this.itemDiscountDisplay || '0') || 0;
            this.itemDiscountValue = val;
            this.cart[this.itemDiscountIdx].itemDiscountMode = this.itemDiscountMode;
            this.cart[this.itemDiscountIdx].itemDiscountValue = val;
            this.recalculateItemDiscount(this.cart[this.itemDiscountIdx]);
            this.showItemDiscount = false;
        },
        clearItemDiscount() {
            if (this.itemDiscountIdx === null) return;
            this.cart[this.itemDiscountIdx].itemDiscountMode = 'flat';
            this.cart[this.itemDiscountIdx].itemDiscountValue = 0;
            this.cart[this.itemDiscountIdx].itemDiscount = 0;
            this.itemDiscountValue = 0;
            this.itemDiscountDisplay = '';
        },

        // Bill discount helpers
        openBillDiscount() {
            this.billDiscountMode = this.discountType;
            this.billDiscountDisplay = this.discountValue > 0 ? String(this.discountValue) : '';
            this.showBillDiscount = true;
        },
        billDiscountKey(k) {
            if (k === '') { this.billDiscountDisplay = this.billDiscountDisplay.slice(0, -1); return; }
            if (k === '.' && this.billDiscountDisplay.includes('.')) return;
            if (this.billDiscountDisplay.length >= 6) return;
            if (this.billDiscountDisplay === '' && k === '0') { this.billDiscountDisplay = '0'; return; }
            this.billDiscountDisplay += String(k);
        },
        applyBillDiscountFromDisplay() {
            const val = parseFloat(this.billDiscountDisplay || '0') || 0;
            this.discountType = this.billDiscountMode;
            this.discountValue = val;
            this.showBillDiscount = false;
        },
        clearBillDiscount() {
            this.discountValue = 0;
            this.discountType = 'flat';
            this.billDiscountDisplay = '';
            this.showBillDiscount = false;
        },

        // Quantity Numpad helpers
        openQtyNumpad(product, cartIdx = null) {
            this.qtyModalProduct = product;
            this.qtyModalCartIdx = cartIdx;
            if (cartIdx !== null) {
                this.qtyModalDisplay = String(this.cart[cartIdx].qty);
                this.qtyModalUnitId = this.cart[cartIdx].unitId;
            } else {
                const existingIdx = this.cart.findIndex(i => i.id === product.id);
                if (existingIdx !== -1) {
                    this.qtyModalDisplay = String(this.cart[existingIdx].qty);
                    this.qtyModalUnitId = this.cart[existingIdx].unitId;
                } else {
                    this.qtyModalUnitId = product.base_unit_id;
                    const unitShortName = (product.base_unit_short_name || (product.base_unit ? product.base_unit.short_name : '') || '').toLowerCase();
                    if (unitShortName === 'g') {
                        this.qtyModalDisplay = '500';
                    } else {
                        this.qtyModalDisplay = '1';
                    }
                }
            }
            this.showQtyModal = true;
        },
        qtyModalKey(k) {
            if (k === '') { this.qtyModalDisplay = this.qtyModalDisplay.slice(0, -1); return; }
            if (k === '.' && this.qtyModalDisplay.includes('.')) return;
            if (this.qtyModalDisplay === '' && k === '0') { this.qtyModalDisplay = '0'; return; }
            this.qtyModalDisplay += String(k);
        },
        qtyModalSelectUnit(unitId) {
            this.qtyModalUnitId = parseInt(unitId);
            
            // Auto-populate default quantity based on the newly selected unit
            let defaultQty = 1;
            let unitShortName = '';
            
            if (this.qtyModalProduct.base_unit_id === this.qtyModalUnitId) {
                unitShortName = this.qtyModalProduct.base_unit_short_name || (this.qtyModalProduct.base_unit ? this.qtyModalProduct.base_unit.short_name : '');
            } else {
                const conv = this.qtyModalProduct.conversions ? this.qtyModalProduct.conversions.find(c => c.unit_id === this.qtyModalUnitId) : null;
                if (conv) {
                    unitShortName = conv.short_name;
                }
            }
            unitShortName = (unitShortName || '').toLowerCase();
            
            if (unitShortName === 'kg') {
                defaultQty = 1;
            } else if (unitShortName === 'g') {
                defaultQty = 500;
            } else if (unitShortName === 'l' || unitShortName === 'lit' || unitShortName === 'litre') {
                defaultQty = 1;
            } else if (unitShortName === 'ml') {
                defaultQty = 500;
            } else {
                defaultQty = 1;
            }
            
            this.qtyModalDisplay = String(defaultQty);
        },
        get qtyPresets() {
            if (!this.qtyModalProduct) return [1, 5, 10, 12, 24];
            
            let unitShortName = '';
            const targetUnitId = this.qtyModalUnitId;
            
            if (this.qtyModalProduct.base_unit_id === targetUnitId) {
                unitShortName = this.qtyModalProduct.base_unit_short_name || (this.qtyModalProduct.base_unit ? this.qtyModalProduct.base_unit.short_name : '');
            } else {
                const conv = this.qtyModalProduct.conversions ? this.qtyModalProduct.conversions.find(c => c.unit_id === targetUnitId) : null;
                if (conv) {
                    unitShortName = conv.short_name;
                }
            }
            
            unitShortName = (unitShortName || '').toLowerCase();
            
            if (unitShortName === 'kg') {
                return [0.25, 0.5, 1, 2, 5];
            } else if (unitShortName === 'g') {
                return [100, 250, 500, 1000];
            } else if (unitShortName === 'l' || unitShortName === 'lit' || unitShortName === 'litre') {
                return [0.25, 0.5, 1, 2, 5];
            } else if (unitShortName === 'ml') {
                return [100, 250, 500, 1000];
            } else {
                return [1, 5, 10, 12, 24];
            }
        },
        qtyModalUnitPrice() {
            if (!this.qtyModalProduct) return 0;
            
            const targetUnitId = this.qtyModalUnitId;
            const basePrice = this.qtyModalProduct.base_price || this.qtyModalProduct.price;
            
            if (this.qtyModalProduct.base_unit_id === targetUnitId) {
                return basePrice;
            }
            
            const conv = this.qtyModalProduct.conversions ? this.qtyModalProduct.conversions.find(c => c.unit_id === targetUnitId) : null;
            if (conv) {
                if (conv.operator === 'multiply') {
                    return basePrice * conv.factor;
                } else if (conv.operator === 'divide') {
                    return conv.factor !== 0 ? basePrice / conv.factor : 0;
                }
            }
            
            return basePrice;
        },
        qtyModalSubtotal() {
            const price = this.qtyModalUnitPrice();
            const qty = parseFloat(this.qtyModalDisplay) || 0;
            return price * qty;
        },
        qtyModalStock() {
            if (!this.qtyModalProduct) return 0;
            
            const p = this.catalog.find(prod => prod.id === this.qtyModalProduct.id);
            if (!p) return 0;
            
            const targetUnitId = this.qtyModalUnitId;
            const stockBalance = p.stock;
            
            if (p.base_unit_id === targetUnitId) {
                return stockBalance;
            }
            
            const conv = p.conversions ? p.conversions.find(c => c.unit_id === targetUnitId) : null;
            if (conv) {
                if (conv.operator === 'multiply') {
                    return conv.factor !== 0 ? stockBalance / conv.factor : 0;
                } else if (conv.operator === 'divide') {
                    return stockBalance * conv.factor;
                }
            }
            
            return stockBalance;
        },
        qtyModalUnitShortName() {
            if (!this.qtyModalProduct) return '';
            const targetUnitId = this.qtyModalUnitId;
            if (this.qtyModalProduct.base_unit_id === targetUnitId) {
                return this.qtyModalProduct.base_unit_short_name || (this.qtyModalProduct.base_unit ? this.qtyModalProduct.base_unit.short_name : '');
            }
            const conv = this.qtyModalProduct.conversions ? this.qtyModalProduct.conversions.find(c => c.unit_id === targetUnitId) : null;
            return conv ? conv.short_name : '';
        },
        applyQtyModal() {
            const qty = parseFloat(this.qtyModalDisplay) || 0;
            const targetUnitId = this.qtyModalUnitId;
            
            if (qty <= 0) {
                if (this.qtyModalCartIdx !== null) {
                    this.removeItem(this.qtyModalCartIdx);
                }
            } else {
                if (this.qtyModalCartIdx !== null) {
                    const item = this.cart[this.qtyModalCartIdx];
                    const p = this.catalog.find(prod => prod.id === item.id);
                    if (p) {
                        let baseQty = 0;
                        if (targetUnitId === p.base_unit_id) {
                            baseQty = qty;
                        } else {
                            const conv = p.conversions.find(c => c.unit_id === targetUnitId);
                            if (conv) {
                                if (conv.operator === 'multiply') {
                                    baseQty = qty * conv.factor;
                                } else if (conv.operator === 'divide') {
                                    baseQty = conv.factor !== 0 ? qty / conv.factor : 0;
                                }
                            } else {
                                baseQty = qty;
                            }
                        }
                        if (baseQty > p.stock) {
                            alert('Insufficient stock!');
                            return;
                        }
                    }
                    
                    item.qty = qty;
                    item.unitId = targetUnitId;
                    
                    let factor = 1;
                    let operator = 'multiply';
                    let unitShortName = item.base_unit_short_name;
                    
                    if (targetUnitId !== item.base_unit_id) {
                        const conv = item.conversions.find(c => c.unit_id === targetUnitId);
                        if (conv) {
                            factor = conv.factor;
                            operator = conv.operator;
                            unitShortName = conv.short_name;
                        }
                    }
                    
                    const basePrice = item.base_price;
                    let newPrice = basePrice;
                    if (operator === 'multiply') {
                        newPrice = basePrice * factor;
                    } else if (operator === 'divide') {
                        newPrice = factor !== 0 ? basePrice / factor : 0;
                    }
                    
                    const updatedPrice = parseFloat(newPrice.toFixed(2));
                    
                    item.price = updatedPrice;
                    item.unitShortName = unitShortName;
                    this.recalculateItemDiscount(item);
                    
                } else {
                    const p = this.qtyModalProduct;
                    let baseQty = 0;
                    if (targetUnitId === p.base_unit_id) {
                        baseQty = qty;
                    } else {
                        const conv = p.conversions.find(c => c.unit_id === targetUnitId);
                        if (conv) {
                            if (conv.operator === 'multiply') {
                                    baseQty = qty * conv.factor;
                            } else if (conv.operator === 'divide') {
                                    baseQty = conv.factor !== 0 ? qty / conv.factor : 0;
                            }
                        } else {
                            baseQty = qty;
                        }
                    }
                    
                    if (baseQty > p.stock) {
                        alert('Insufficient stock!');
                        return;
                    }
                    
                    const existingIdx = this.cart.findIndex(i => i.id === p.id);
                    
                    let factor = 1;
                    let operator = 'multiply';
                    let unitShortName = p.base_unit.short_name;
                    
                    if (targetUnitId !== p.base_unit_id) {
                        const conv = p.conversions.find(c => c.unit_id === targetUnitId);
                        if (conv) {
                            factor = conv.factor;
                            operator = conv.operator;
                            unitShortName = conv.short_name;
                        }
                    }
                    
                    const basePrice = p.price;
                    let newPrice = basePrice;
                    if (operator === 'multiply') {
                        newPrice = basePrice * factor;
                    } else if (operator === 'divide') {
                        newPrice = factor !== 0 ? basePrice / factor : 0;
                    }
                    
                    if (existingIdx !== -1) {
                        const item = this.cart[existingIdx];
                        const updatedPrice = parseFloat(newPrice.toFixed(2));
                        item.qty = qty;
                        item.unitId = targetUnitId;
                        item.price = updatedPrice;
                        item.unitShortName = unitShortName;
                        this.recalculateItemDiscount(item);
                    } else {
                        this.cart.unshift({
                            id: p.id,
                            name: p.name,
                            category: p.category || 'General',
                            base_price: p.price,
                            price: parseFloat(newPrice.toFixed(2)),
                            qty: qty,
                            unitId: targetUnitId,
                            base_unit_id: p.base_unit_id,
                            base_unit_short_name: p.base_unit.short_name,
                            unitShortName: unitShortName,
                            conversions: p.conversions,
                            itemDiscountMode: 'flat',
                            itemDiscountValue: 0,
                            itemDiscount: 0,
                            taxRate: p.taxRate,
                            taxName: p.taxName
                        });
                    }
                }
            }
            this.showQtyModal = false;
            this.qtyModalProduct = null;
            this.qtyModalCartIdx = null;
            this.qtyModalDisplay = '';
        },
        clearQtyModal() {
            if (this.qtyModalCartIdx !== null) {
                this.removeItem(this.qtyModalCartIdx);
            }
            this.showQtyModal = false;
            this.qtyModalProduct = null;
            this.qtyModalCartIdx = null;
            this.qtyModalDisplay = '';
        },

        // Long Press (Hold) handlers
        startHold(product, cartIdx = null) {
            if (product.stock <= 0 && cartIdx === null) return;
            this.isHolding = false;
            this.holdTimer = setTimeout(() => {
                this.isHolding = true;
                this.openQtyNumpad(product, cartIdx);
            }, 600);
        },
        clearHold() {
            clearTimeout(this.holdTimer);
        },

        // Numpad helpers
        openNumpad() {
            this.numpadDisplay = this.cashTendered > 0 ? String(this.cashTendered) : '';
            this.showNumpad = true;
        },
        numpadKey(k) {
            if (k === '') { this.numpadDisplay = this.numpadDisplay.slice(0, -1); return; }
            if (k === '.' && this.numpadDisplay.includes('.')) return;
            if (this.numpadDisplay.length >= 8) return;
            this.numpadDisplay += String(k);
        },
        numpadSet(val) { this.numpadDisplay = String(parseFloat(val.toFixed(2))); },
        numpadConfirm() {
            const val = parseFloat(this.numpadDisplay) || 0;
            this.cashTendered = val;
            this.showNumpad = false;
        },

        handleKey(e) {
            if (e.key === 'F2') { e.preventDefault(); if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); }
            if (e.key === 'F3') { e.preventDefault(); if (this.$refs.customerSearchInput) this.$refs.customerSearchInput.focus(); }
            if (e.key === 'F4') { e.preventDefault(); this.holdBill(); }
            if (e.key === 'F7') { e.preventDefault(); this.showHeldBillsModal = !this.showHeldBillsModal; }
            if (e.key === 'F8') { e.preventDefault(); this.checkout(); }
            if (e.key === 'F9') { e.preventDefault(); this.clearCart(); }
            if (e.key === 'Escape') {
                e.preventDefault();
                this.showNumpad = false;
                this.showItemDiscount = false;
                this.showBillDiscount = false;
                this.showQtyModal = false;
                this.showHeldBillsModal = false;
                this.showCartModal = false;
                this.showReceipt = false;
                this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
            }
        },

        checkout() {
            if (!this.business.has_active_shift) {
                alert('No active shift. Please open a shift first.');
                return;
            }
            if (this.cart.length === 0 || this.processing) return;
            
            if (this.paymentMethod === 'split') {
                const totalSplit = parseFloat((this.splitCash + this.splitDigital).toFixed(2));
                if (totalSplit !== this.grandTotal) {
                    alert('Split payments sum must equal Grand Total.');
                    return;
                }
            }

            if (this.paymentMethod === 'on_account' && !this.selectedCustomer) {
                alert('A customer must be assigned for ledger payment.');
                return;
            }

            this.processing = true;
            
            // Format items array for controller
            const payload = this.cart.map(i => ({
                id: i.id,
                name: i.name,
                price: i.price,
                qty: i.qty,
                unitId: i.unitId,
                itemDiscount: i.itemDiscount,
                taxRate: i.taxRate,
                taxName: i.taxName,
                total: this.itemTotalPrice(i)
            }));

            @this.call(
                'checkout',
                payload,
                this.paymentMethod,
                this.discount,
                this.cashTendered,
                this.splitCash,
                this.splitDigital,
                this.selectedCustomer ? this.selectedCustomer.id : null,
                this.calculatedPointsEarned,
                this.redeemPoints ? (parseFloat(this.pointsToRedeem) || 0) : 0,
                this.loyaltyDiscountAmount
            );
        },

        onCheckoutComplete(detail) {
            // Unpack event payload details (handles different Livewire version packaging styles)
            let data = detail || {};
            if (Array.isArray(detail) && detail.length > 0) {
                data = detail[0];
            }

            this.lastCart = [...this.cart];
            
            // Backup calculations using local Alpine state to guarantee values exist
            const localGrandTotal = this.grandTotal;
            const localChangeDue = this.changeDue;

            this.lastSubtotal = this.subtotal;
            this.lastTax = this.taxAmount;
            this.lastDiscount = this.discount + this.loyaltyDiscountAmount;
            
            // Extract from event data or fallback to local Alpine calculations
            this.lastTotal = (data.total !== undefined && data.total !== null) ? parseFloat(data.total) : localGrandTotal;
            this.lastPayment = data.paymentMethod || this.paymentMethod;
            this.lastCashTendered = parseFloat(this.cashTendered) || 0;
            this.lastChange = (data.change !== undefined && data.change !== null) ? parseFloat(data.change) : localChangeDue;
            
            this.lastSplitCash = parseFloat(this.splitCash) || 0;
            this.lastSplitDigital = parseFloat(this.splitDigital) || 0;
            this.lastCustomer = this.selectedCustomer ? { ...this.selectedCustomer } : null;
            this.receiptNo = data.receiptNumber || '';
            this.receiptDate = new Date().toLocaleString();
            
            this.lastLoyaltyPointsEarned = data.loyaltyPointsEarned || 0;
            this.lastLoyaltyPointsRedeemed = data.loyaltyPointsRedeemed || 0;
            this.lastLoyaltyPointsRedeemedAmount = data.loyaltyPointsRedeemedAmount || 0;
            this.lastCustomerNewPoints = data.updatedCustomerPoints || 0;

            this.clearCart();
            this.deselectCustomer();
            this.customerQuery = '';
            this.customerResults = [];
            this.activeTab = 'products';
            this.processing = false;
            this.showReceipt = true;
            this.showCartModal = false;
            this.generatedReceiptUrl = data.receiptUrl;
            this.showWhatsappForm = false;
            this.showDigitalModal = false;
            this.digitalLoading = false;
            this.whatsappCopied = false;
            this.whatsappPhone = this.lastCustomer && this.lastCustomer.phone ? this.lastCustomer.phone : '';

            // Recalculate local stocks in the grid catalog
            this.catalog = this.catalog.map(p => {
                const sold = this.lastCart.find(i => i.id === p.id);
                if (sold) {
                    const baseQty = this.getItemBaseQty(sold);
                    return { ...p, stock: Math.max(0, parseFloat((p.stock - baseQty).toFixed(4))) };
                }
                return p;
            });

            this.$nextTick(() => { if (this.$refs.barcodeInput) this.$refs.barcodeInput.focus(); });
        },

        openDigitalModal() {
            this.receiptShareMessage = '';
            this.showDigitalModal = true;
            this.digitalLoading = false;
        },

        sendReceiptViaWhatsapp() {
            if (!this.whatsappPhone) {
                alert('Please enter a phone number.');
                return;
            }

            // Clean phone number (remove spaces, dashes, + signs)
            const cleanNumber = this.whatsappPhone.replace(/\D/g, '');
            if (cleanNumber.length < 10) {
                alert('Please enter a valid phone number with country code (e.g. 919876543210).');
                return;
            }

            const url = this.generatedReceiptUrl;
            const message = `Hello! Thank you for your business at ${this.business.shop_name}. You can view and download your digital receipt here: ${url}`;
            const whatsappUrl = `https://wa.me/${cleanNumber}?text=${encodeURIComponent(message)}`;

            window.open(whatsappUrl, '_blank');
        },

        async copyReceiptLink() {
            const url = this.generatedReceiptUrl;
            this.receiptShareMessage = '';
            this.whatsappCopied = false;
            try {
                await navigator.clipboard.writeText(url);
            } catch {
                const tempInput = document.createElement('input');
                tempInput.value = url;
                document.body.appendChild(tempInput);
                let copied = false;
                try {
                    tempInput.select();
                    copied = document.execCommand('copy');
                } catch {
                    // Some browsers disable both clipboard APIs.
                } finally {
                    tempInput.remove();
                }
                if (!copied) {
                    this.receiptShareMessage = 'Copy failed. Select the receipt link above and copy it manually.';
                    return;
                }
            }
            this.whatsappCopied = true;
            setTimeout(() => { this.whatsappCopied = false; }, 2000);
        },

        async shareReceipt() {
            this.receiptShareMessage = '';
            try {
                await navigator.share({
                    title: 'Receipt ' + this.receiptNo,
                    text: `Here is your digital receipt from ${this.business.shop_name}`,
                    url: this.generatedReceiptUrl
                });
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    this.receiptShareMessage = 'Sharing is unavailable. Use Copy link instead.';
                }
            }
        }
    };
}
        </script>
    </div>
