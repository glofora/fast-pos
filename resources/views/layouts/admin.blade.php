<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="FastPOS — Point of Sale and Inventory Back-Office">
    <title>FastPOS — {{ $title ?? 'Dashboard' }}</title>
    <script>
        if (localStorage.getItem('theme') === 'light' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: light)').matches)) {
            document.documentElement.classList.add('light');
        } else {
            document.documentElement.classList.remove('light');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        :root {
            --font-sans: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);

            /* Graphite Dark Ramp */
            --color-bg-deep:       #0f0f10;
            --color-bg:            #141415;
            --color-surface:       #19191b;
            --color-surface2:      #232325;
            --color-border:        rgba(237, 237, 237, 0.08);
            --color-border-strong: rgba(237, 237, 237, 0.16);
            --color-text:          #ededed;
            --color-text-secondary:#a1a1a6;
            --color-muted:         #7a7a80;

            /* Till Emerald Accent & Warm Brass Signal */
            --color-accent:        #10b981;
            --color-accent-hov:    #34d399;
            --color-accent-ink:    #071a12;
            --color-accent-text:   #34d399;
            --color-accent-soft:   rgba(16, 185, 129, 0.12);

            --color-success:       #4cc38a;
            --color-warning:       #f59e0b;
            --color-danger:        #e5484d;
            --color-row-hover:     rgba(237, 237, 237, 0.03);
        }
        html.light {
            --color-bg-deep:       #f4f4f5;
            --color-bg:            #fafafa;
            --color-surface:       #ffffff;
            --color-surface2:      #f4f4f5;
            --color-border:        rgba(23, 23, 23, 0.09);
            --color-border-strong: rgba(23, 23, 23, 0.18);
            --color-text:          #171717;
            --color-text-secondary:#525252;
            --color-muted:         #6e6e73;

            --color-accent:        #047857;
            --color-accent-hov:    #065f46;
            --color-accent-ink:    #ffffff;
            --color-accent-text:   #047857;
            --color-accent-soft:   rgba(4, 120, 87, 0.09);

            --color-success:       #16a34a;
            --color-warning:       #b45309;
            --color-danger:        #dc2626;
            --color-row-hover:     rgba(23, 23, 23, 0.03);
        }

        body {
            font-family: var(--font-sans);
            background: var(--color-bg);
            color: var(--color-text);
            margin: 0;
            min-height: 100vh;
            display: flex;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Utilities */
        .tabular { font-variant-numeric: tabular-nums; }
        .mono { font-family: var(--font-mono); font-variant-numeric: tabular-nums; }
        .kbd {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 500;
            line-height: 1;
            padding: 3px 6px;
            border-radius: 4px;
            background: var(--color-surface2);
            border: 1px solid var(--color-border-strong);
            color: var(--color-text-secondary);
        }
        .till-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--color-accent);
            display: inline-block;
            flex-shrink: 0;
        }

        /* Sidebar */
        .sidebar {
            width: 248px;
            background: var(--color-bg-deep);
            border-right: 1px solid var(--color-border);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            height: 100vh;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .sidebar-brand {
            height: 56px;
            padding: 0 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 17px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--color-text);
            border-bottom: 1px solid var(--color-border);
            flex-shrink: 0;
        }
        .sidebar-logo {
            display: inline-flex;
            align-items: center;
            gap: inherit;
            color: inherit;
            text-decoration: none;
        }
        .sidebar-mark {
            width: 22px;
            height: 22px;
            border-radius: 6px;
            background: var(--color-accent-soft);
            border: 1px solid rgba(16, 185, 129, 0.28);
            color: var(--color-accent-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .sidebar-nav {
            flex: 1;
            padding: 8px 12px 16px;
            overflow-y: auto;
        }
        .sidebar-nav::-webkit-scrollbar { width: 4px; }
        .sidebar-nav::-webkit-scrollbar-track { background: transparent; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: var(--color-border-strong); border-radius: 4px; }

        .nav-section {
            padding: 20px 10px 6px;
            font-size: 12px;
            font-weight: 500;
            color: var(--color-muted);
        }
        .nav-section:first-child { padding-top: 8px; }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            height: 34px;
            padding: 0 10px;
            color: var(--color-text-secondary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 400;
            border-radius: 8px;
            border: 1px solid transparent;
            transition: background-color 140ms var(--ease-out), color 140ms var(--ease-out), border-color 140ms var(--ease-out);
            margin-bottom: 2px;
        }
        .nav-link:hover {
            color: var(--color-text);
            background: var(--color-row-hover);
        }
        .nav-link.active {
            color: var(--color-text);
            background: var(--color-surface2);
            border-color: var(--color-border);
            font-weight: 500;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }
        html.light .nav-link.active {
            background: var(--color-surface);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .nav-link svg {
            width: 16px;
            height: 16px;
            stroke-width: 1.5;
            flex-shrink: 0;
            color: var(--color-muted);
            transition: color 140ms var(--ease-out);
        }
        .nav-link:hover svg,
        .nav-link.active svg {
            color: var(--color-accent-text);
        }

        .nav-sub-link {
            display: flex;
            align-items: center;
            gap: 10px;
            height: 32px;
            padding: 0 10px 0 36px;
            color: var(--color-muted);
            text-decoration: none;
            font-size: 13px;
            font-weight: 400;
            border-radius: 8px;
            border: 1px solid transparent;
            transition: background-color 140ms var(--ease-out), color 140ms var(--ease-out);
            margin-bottom: 2px;
        }
        .nav-sub-link:hover {
            color: var(--color-text);
            background: var(--color-row-hover);
        }
        .nav-sub-link.active {
            color: var(--color-text);
            background: var(--color-surface2);
            border-color: var(--color-border);
            font-weight: 500;
        }
        html.light .nav-sub-link.active {
            background: var(--color-surface);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }
        .nav-sub-link svg {
            width: 15px;
            height: 15px;
            stroke-width: 1.5;
            flex-shrink: 0;
            color: var(--color-muted);
        }
        .nav-sub-link.active svg { color: var(--color-accent-text); }

        .sidebar-footer {
            padding: 12px 16px;
            border-top: 1px solid var(--color-border);
            font-size: 13px;
            color: var(--color-muted);
            flex-shrink: 0;
            background: var(--color-bg-deep);
        }

        /* Main Shell */
        .main-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
        }
        .topbar {
            height: 56px;
            background: var(--color-surface);
            border-bottom: 1px solid var(--color-border);
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .topbar-title {
            font-size: 15px;
            font-weight: 500;
            color: var(--color-text);
        }
        .topbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
        }
        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 24px 28px;
        }
        .content-container {
            max-width: 1440px;
            margin: 0 auto;
        }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            line-height: 18px;
            border: 1px solid var(--color-border);
            background: var(--color-surface2);
            color: var(--color-text-secondary);
        }
        .badge-admin {
            background: var(--color-accent-soft);
            border-color: rgba(16, 185, 129, 0.24);
            color: var(--color-accent-text);
        }
        .badge-superadmin {
            background: rgba(245, 158, 11, 0.12);
            border-color: rgba(245, 158, 11, 0.24);
            color: var(--color-warning);
        }
        .badge-cashier {
            background: var(--color-accent-soft);
            border-color: rgba(16, 185, 129, 0.24);
            color: var(--color-accent-text);
        }
        .badge-success {
            background: rgba(76, 195, 138, 0.12);
            border-color: rgba(76, 195, 138, 0.24);
            color: var(--color-success);
        }
        .badge-danger {
            background: rgba(229, 72, 77, 0.12);
            border-color: rgba(229, 72, 77, 0.24);
            color: var(--color-danger);
        }
        .badge-warning {
            background: rgba(245, 158, 11, 0.12);
            border-color: rgba(245, 158, 11, 0.24);
            color: var(--color-warning);
        }

        /* Cards */
        .card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 20px;
        }
        html.light .card {
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
        }

        /* Alerts */
        .alert {
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 13px;
            border: 1px solid var(--color-border);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-success {
            background: rgba(76, 195, 138, 0.1);
            border-color: rgba(76, 195, 138, 0.28);
            color: var(--color-success);
        }
        .alert-error {
            background: rgba(229, 72, 77, 0.1);
            border-color: rgba(229, 72, 77, 0.28);
            color: var(--color-danger);
        }
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border-color: rgba(245, 158, 11, 0.28);
            color: var(--color-warning);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 34px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            border: 1px solid transparent;
            text-decoration: none;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out), transform 120ms var(--ease-out), opacity 140ms var(--ease-out);
            white-space: nowrap;
        }
        .btn:active { transform: scale(0.98); }
        .btn:focus-visible { outline: 2px solid var(--color-accent); outline-offset: 2px; }

        .btn-primary {
            background: var(--color-text);
            color: var(--color-bg);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12);
        }
        .btn-primary:hover { opacity: 0.9; }

        .btn-accent {
            background: var(--color-accent);
            color: var(--color-accent-ink);
        }
        .btn-accent:hover { background: var(--color-accent-hov); }

        .btn-danger {
            background: rgba(229, 72, 77, 0.12);
            color: var(--color-danger);
            border-color: rgba(229, 72, 77, 0.28);
        }
        .btn-danger:hover {
            background: var(--color-danger);
            color: #ffffff;
            border-color: var(--color-danger);
        }

        .btn-ghost {
            background: var(--color-surface2);
            color: var(--color-text-secondary);
            border-color: var(--color-border);
        }
        .btn-ghost:hover {
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }

        .btn-success {
            background: var(--color-accent);
            color: var(--color-accent-ink);
        }
        .btn-success:hover { background: var(--color-accent-hov); }

        .btn-sm {
            height: 28px;
            padding: 0 10px;
            font-size: 12px;
            border-radius: 6px;
        }

        /* Tables */
        .tbl {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .tbl th {
            background: var(--color-bg-deep);
            padding: 10px 14px;
            text-align: left;
            font-size: 12px;
            font-weight: 500;
            color: var(--color-muted);
            border-bottom: 1px solid var(--color-border);
        }
        .tbl td {
            padding: 10px 14px;
            border-bottom: 1px solid var(--color-border);
            vertical-align: middle;
            font-variant-numeric: tabular-nums;
        }
        .tbl tbody tr:last-child td { border-bottom: none; }
        .tbl tbody tr {
            transition: background-color 120ms var(--ease-out);
        }
        .tbl tbody tr:hover { background: var(--color-row-hover); }

        /* Forms */
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--color-text-secondary);
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            height: 36px;
            padding: 0 12px;
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            color: var(--color-text);
            font-size: 13px;
            font-family: inherit;
            outline: none;
            transition: border-color 140ms var(--ease-out), background-color 140ms var(--ease-out);
        }
        textarea.form-input {
            height: auto;
            padding: 8px 12px;
        }
        .form-input:focus { border-color: var(--color-accent); }
        .form-input::placeholder { color: var(--color-muted); }
        .form-error { color: var(--color-danger); font-size: 12px; margin-top: 4px; display: block; }

        /* Modal */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 10, 11, 0.72);
            z-index: 200;
            display: grid;
            place-items: center;
            overflow-y: auto;
            padding: 24px 16px;
        }
        .modal-box {
            background: var(--color-surface);
            border: 1px solid var(--color-border-strong);
            border-radius: 16px;
            padding: 24px;
            width: 100%;
            max-width: 520px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.36);
        }
        .modal-title {
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 16px 0;
            color: var(--color-text);
        }

        /* Stats */
        .stat-card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 20px;
        }
        .stat-label {
            font-size: 13px;
            color: var(--color-muted);
            font-weight: 400;
            margin-bottom: 8px;
        }
        .stat-value {
            font-size: 28px;
            font-weight: 500;
            line-height: 1.1;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
            color: var(--color-text);
        }
        .stat-meta {
            font-size: 12px;
            color: var(--color-muted);
            margin-top: 8px;
            font-variant-numeric: tabular-nums;
        }

        /* Grids */
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }
        .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; }

        /* Misc */
        .flex { display: flex; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .gap-4 { gap: 16px; }
        .mt-4 { margin-top: 16px; }
        .mb-4 { margin-bottom: 16px; }
        .text-sm { font-size: 13px; }
        .text-xs { font-size: 12px; }
        .font-medium { font-weight: 500; }
        .font-semibold { font-weight: 600; }
        .font-bold { font-weight: 600; }
        .text-muted { color: var(--color-muted); }
        .text-secondary { color: var(--color-text-secondary); }
        .text-success { color: var(--color-success); }
        .text-danger { color: var(--color-danger); }
        .text-warning { color: var(--color-warning); }
        .text-accent { color: var(--color-accent-text); }
        .w-full { width: 100%; }
        .rounded { border-radius: 8px; }
        select.form-input { cursor: pointer; }
        .stock-low { color: var(--color-danger); font-weight: 500; }

        /* Pagination */
        nav[role="navigation"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 4px 0;
            width: 100%;
        }
        nav[role="navigation"] svg {
            width: 16px;
            height: 16px;
            display: inline-block;
            vertical-align: middle;
        }
        nav[role="navigation"] .flex.justify-between {
            width: 100%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        nav[role="navigation"] > div:first-child { display: none !important; }
        nav[role="navigation"] > div:last-child {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            flex-wrap: wrap;
            gap: 12px;
        }
        @media (max-width: 640px) {
            nav[role="navigation"] > div:first-child {
                display: flex !important;
                width: 100%;
                justify-content: space-between;
            }
            nav[role="navigation"] > div:last-child { display: none !important; }
        }
        nav[role="navigation"] span, nav[role="navigation"] a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 500;
            color: var(--color-text-secondary);
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            border-radius: 6px;
            text-decoration: none;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out);
            cursor: pointer;
        }
        nav[role="navigation"] a:hover {
            color: var(--color-text);
            border-color: var(--color-border-strong);
        }
        nav[role="navigation"] span[aria-current="page"] > span {
            color: var(--color-bg);
            background: var(--color-text) !important;
            border-color: var(--color-text) !important;
        }
        nav[role="navigation"] span[aria-disabled="true"] {
            opacity: 0.45;
            cursor: not-allowed;
        }
        nav[role="navigation"] span[aria-disabled="true"] > span,
        nav[role="navigation"] span > span,
        nav[role="navigation"] a > span {
            background: transparent !important;
            border: none !important;
            padding: 0 !important;
            color: inherit !important;
        }

        /* Responsive Layout */
        @media (max-width: 991px) {
            body { position: relative; }
            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: -248px;
                z-index: 1000;
                transition: left 220ms var(--ease-out);
                height: 100vh;
            }
            .sidebar.active { left: 0; }
            .sidebar-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(10, 10, 11, 0.7);
                z-index: 999;
            }
            .sidebar-backdrop.active { display: block; }
            #sidebar-toggle { display: flex !important; }
            .topbar { padding: 0 16px; }
            .main-content { padding: 16px; }
        }
        @media (max-width: 480px) {
            .topbar-user-date { display: none; }
            .main-content { padding: 12px; }
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            gap: 16px;
        }
        .page-title {
            font-size: 24px;
            font-weight: 500;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin: 0;
            color: var(--color-text);
        }
        .page-subtitle {
            font-size: 13px;
            color: var(--color-muted);
            margin: 4px 0 0 0;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .table-responsive::-webkit-scrollbar { height: 6px; }
        .table-responsive::-webkit-scrollbar-track { background: var(--color-surface); }
        .table-responsive::-webkit-scrollbar-thumb { background: var(--color-border-strong); border-radius: 4px; }

        .btn-theme-toggle {
            color: var(--color-muted);
            background: transparent;
            border: 1px solid transparent;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            cursor: pointer;
            transition: background-color 140ms var(--ease-out), color 140ms var(--ease-out), border-color 140ms var(--ease-out);
        }
        .btn-theme-toggle:hover {
            color: var(--color-text);
            background: var(--color-surface2);
            border-color: var(--color-border);
        }

        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 768px) {
            .grid-2, .grid-3, .grid-4 {
                grid-template-columns: 1fr !important;
                gap: 12px !important;
            }
            .tbl { min-width: 600px; }
        }

        @media (max-width: 640px) {
            .page-header {
                flex-direction: column;
                align-items: stretch;
                gap: 12px;
            }
            .page-header > button,
            .page-header > a,
            .page-header > div,
            .page-header > form {
                width: 100% !important;
                justify-content: center !important;
            }
            .form-grid-2 { grid-template-columns: 1fr !important; }
            .modal-box { width: 95% !important; padding: 20px !important; }
        }
    </style>
</head>
<body>

<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

{{-- SIDEBAR --}}
<aside class="sidebar">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="sidebar-logo">
            <span class="sidebar-mark" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="12" rx="2"/>
                    <path d="M7 20h10M9 16v4M15 16v4"/>
                </svg>
            </span>
            <span>FastPOS</span>
        </a>
        <x-source-link />
    </div>
    <nav class="sidebar-nav">
        @if (auth()->user()->role === 'superadmin')
            <div class="nav-section">Platform</div>
            <a href="{{ route('superadmin.dashboard') }}" class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                Dashboard
            </a>
            <a href="{{ route('superadmin.stores') }}" class="nav-link {{ request()->routeIs('superadmin.stores') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Stores directory
            </a>
        @else
            <div class="nav-section">Overview</div>
            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                Dashboard
            </a>
            <a href="{{ route('admin.sales') }}" class="nav-link {{ request()->routeIs('admin.sales') && !request()->routeIs('admin.sales.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Sales reports
            </a>
            <a href="{{ route('admin.sales.top-products') }}" class="nav-sub-link {{ request()->routeIs('admin.sales.top-products') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                Top products
            </a>
            <a href="{{ route('admin.sales.transactions') }}" class="nav-sub-link {{ request()->routeIs('admin.sales.transactions') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                Transaction log
            </a>
            <a href="{{ route('admin.sales.canceled-items') }}" class="nav-sub-link {{ request()->routeIs('admin.sales.canceled-items') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                Canceled items
            </a>
            <a href="{{ route('admin.sales.profit-loss') }}" class="nav-sub-link {{ request()->routeIs('admin.sales.profit-loss') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                Profit & loss
            </a>

            <div class="nav-section">Register & CRM</div>
            <a href="{{ route('shift.index') }}" class="nav-link {{ request()->routeIs('shift.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Shift management
            </a>
            <a href="{{ route('admin.shifts') }}" class="nav-sub-link {{ request()->routeIs('admin.shifts') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/></svg>
                Shift audit log
            </a>
            <a href="{{ route('pos') }}" class="nav-link {{ request()->routeIs('pos') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="12" rx="2"/><path d="M6 20h12"/><path d="M12 16v4"/></svg>
                POS terminal
            </a>
            <a href="{{ route('admin.customers') }}" class="nav-link {{ request()->routeIs('admin.customers') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Customers
            </a>

            <div class="nav-section">Inventory</div>
            <a href="{{ route('admin.inventory') }}" class="nav-link {{ request()->routeIs('admin.inventory') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                Products & catalog
            </a>
            <a href="{{ route('admin.purchases') }}" class="nav-link {{ request()->routeIs('admin.purchases') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                Purchases
            </a>

            <div class="nav-section">Settings</div>
            <a href="{{ route('admin.users') }}" class="nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Team & users
            </a>
            <a href="{{ route('admin.printer') }}" class="nav-link {{ request()->routeIs('admin.printer') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Printer
            </a>
            <a href="{{ route('admin.settings') }}" class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Business & taxes
            </a>
        @endif
    </nav>
    <div class="sidebar-footer">
        <div style="font-weight:500; color: var(--color-text);">{{ auth()->user()->name }}</div>
        <div style="display:flex; align-items:center; justify-content:space-between; margin-top:8px;">
            @if (auth()->user()->role === 'superadmin')
                <span class="badge badge-superadmin">Super admin</span>
            @else
                <span class="badge badge-admin">Admin</span>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" style="background:none;border:none;color:var(--color-muted);cursor:pointer;font-size:12px;font-family:inherit;">Sign out</button>
            </form>
        </div>
    </div>
</aside>

{{-- MAIN CONTENT --}}
<div class="main-wrapper">
    <div class="topbar">
        <div style="display: flex; align-items: center; gap: 12px;">
            <button id="sidebar-toggle" style="background: none; border: none; color: var(--color-text); cursor: pointer; display: none; align-items: center; justify-content: center; padding: 4px;" aria-label="Open navigation">
                <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" style="width: 18px; height: 18px;"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <span class="topbar-title">{{ $title ?? 'Dashboard' }}</span>
        </div>
        <div class="topbar-user">
            <button id="theme-toggle" class="btn-theme-toggle" title="Toggle theme" aria-label="Toggle theme">
                <svg id="theme-toggle-dark-icon" style="width: 16px; height: 16px; display: none;" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
                <svg id="theme-toggle-light-icon" style="width: 16px; height: 16px; display: none;" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                </svg>
            </button>
            <span class="topbar-user-date mono text-muted" style="font-size: 12px;">{{ now()->format('D, d M Y') }}</span>
        </div>
    </div>
    <main class="main-content">
        <div class="content-container">
            {{ $slot }}
        </div>
    </main>
</div>

<script>
(function() {
    let isConfirmed = false;

    const style = document.createElement('style');
    style.innerHTML = `
        .custom-dialog-overlay {
            position: fixed;
            inset: 0;
            background: rgba(10, 10, 11, 0.72);
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 160ms cubic-bezier(0.22, 1, 0.36, 1);
        }
        .custom-dialog-overlay.active {
            opacity: 1;
            pointer-events: auto;
        }
        .custom-dialog-box {
            background: var(--color-surface);
            border: 1px solid var(--color-border-strong);
            border-radius: 16px;
            padding: 24px;
            width: 90%;
            max-width: 420px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
            transform: translateY(6px) scale(0.98);
            transition: transform 180ms cubic-bezier(0.22, 1, 0.36, 1);
            color: var(--color-text);
        }
        .custom-dialog-overlay.active .custom-dialog-box {
            transform: translateY(0) scale(1);
        }
        .custom-dialog-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .custom-dialog-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .custom-dialog-icon.confirm {
            background: rgba(229, 72, 77, 0.12);
            color: var(--color-danger);
        }
        .custom-dialog-icon.alert {
            background: var(--color-accent-soft);
            color: var(--color-accent-text);
        }
        .custom-dialog-title {
            font-size: 16px;
            font-weight: 600;
        }
        .custom-dialog-message {
            font-size: 13px;
            color: var(--color-text-secondary);
            line-height: 1.5;
            margin-bottom: 20px;
            word-break: break-word;
        }
        .custom-dialog-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }
        .custom-dialog-btn {
            height: 34px;
            padding: 0 14px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
            font-family: inherit;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 140ms cubic-bezier(0.22, 1, 0.36, 1), border-color 140ms cubic-bezier(0.22, 1, 0.36, 1), opacity 140ms;
        }
        .custom-dialog-btn-cancel {
            background: var(--color-surface2);
            color: var(--color-text-secondary);
            border-color: var(--color-border);
        }
        .custom-dialog-btn-cancel:hover {
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }
        .custom-dialog-btn-confirm {
            background: var(--color-danger);
            color: #ffffff;
        }
        .custom-dialog-btn-confirm:hover { opacity: 0.9; }
        .custom-dialog-btn-alert {
            background: var(--color-text);
            color: var(--color-bg);
        }
        .custom-dialog-btn-alert:hover { opacity: 0.9; }
    `;
    document.head.appendChild(style);

    const overlay = document.createElement('div');
    overlay.className = 'custom-dialog-overlay';
    overlay.innerHTML = `
        <div class="custom-dialog-box" role="dialog" aria-modal="true">
            <div class="custom-dialog-header">
                <div class="custom-dialog-icon confirm" id="custom-dialog-icon-box">
                    <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                    </svg>
                </div>
                <div class="custom-dialog-title" id="custom-dialog-title-text">Confirm action</div>
            </div>
            <div class="custom-dialog-message" id="custom-dialog-message-text">Are you sure you want to proceed?</div>
            <div class="custom-dialog-actions">
                <button type="button" class="custom-dialog-btn custom-dialog-btn-cancel" id="custom-dialog-btn-cancel-elem">Cancel</button>
                <button type="button" class="custom-dialog-btn custom-dialog-btn-confirm" id="custom-dialog-btn-confirm-elem">Confirm</button>
            </div>
        </div>
    `;
    document.body.appendChild(overlay);

    const titleEl = document.getElementById('custom-dialog-title-text');
    const msgEl = document.getElementById('custom-dialog-message-text');
    const cancelBtn = document.getElementById('custom-dialog-btn-cancel-elem');
    const confirmBtn = document.getElementById('custom-dialog-btn-confirm-elem');
    const iconBox = document.getElementById('custom-dialog-icon-box');

    function closeDialog() {
        overlay.classList.remove('active');
        document.removeEventListener('keydown', handleKeydown);
    }

    function handleKeydown(e) {
        if (e.key === 'Escape') {
            cancelBtn.click();
        } else if (e.key === 'Enter') {
            confirmBtn.click();
        }
    }

    window.alert = function(message) {
        titleEl.textContent = 'Notice';
        msgEl.textContent = message;

        iconBox.className = 'custom-dialog-icon alert';
        iconBox.innerHTML = `
            <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>
            </svg>
        `;

        cancelBtn.style.display = 'none';
        confirmBtn.className = 'custom-dialog-btn custom-dialog-btn-alert';
        confirmBtn.textContent = 'OK';

        overlay.classList.add('active');
        document.addEventListener('keydown', handleKeydown);

        confirmBtn.onclick = function() {
            closeDialog();
        };
    };

    let lastActiveElement = null;

    window.addEventListener('click', function(e) {
        let target = e.target.closest('[wire\\:confirm]') || e.target.closest('[onclick]') || e.target;
        if (target) {
            lastActiveElement = target;
        }
    }, true);

    window.confirm = function(message) {
        if (isConfirmed) {
            isConfirmed = false;
            return true;
        }

        if (!lastActiveElement) {
            lastActiveElement = document.activeElement;
        }

        titleEl.textContent = 'Confirm action';
        msgEl.textContent = message;

        iconBox.className = 'custom-dialog-icon confirm';
        iconBox.innerHTML = `
            <svg fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" style="width: 16px; height: 16px;">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
        `;

        cancelBtn.style.display = 'block';
        confirmBtn.className = 'custom-dialog-btn custom-dialog-btn-confirm';
        confirmBtn.textContent = 'Confirm';

        overlay.classList.add('active');
        document.addEventListener('keydown', handleKeydown);

        confirmBtn.onclick = function() {
            closeDialog();
            isConfirmed = true;
            if (lastActiveElement) {
                lastActiveElement.click();
            }
            lastActiveElement = null;
        };

        cancelBtn.onclick = function() {
            closeDialog();
            isConfirmed = false;
            lastActiveElement = null;
        };

        return false;
    };

    window.addEventListener('click', async function(e) {
        const shareButton = e.target.closest('[data-native-share]');
        if (!shareButton) {
            return;
        }

        const shareText = shareButton.dataset.shareText || '';
        const fallbackUrl = shareButton.dataset.fallbackUrl || '';

        if (navigator.share) {
            try {
                await navigator.share({
                    title: 'FastPOS store login details',
                    text: shareText,
                });
                return;
            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }
            }
        }

        if (fallbackUrl.startsWith('mailto:')) {
            window.location.href = fallbackUrl;
            return;
        }

        if (fallbackUrl) {
            window.open(fallbackUrl, '_blank', 'noopener');
        }
    });

    window.addEventListener('click', async function(e) {
        const copyButton = e.target.closest('[data-copy-target]');
        if (!copyButton) {
            return;
        }

        const target = document.querySelector(copyButton.dataset.copyTarget);
        if (!target) {
            return;
        }

        target.select();
        target.setSelectionRange(0, target.value.length);

        try {
            await navigator.clipboard.writeText(target.value);
        } catch (error) {
            document.execCommand('copy');
        }

        const originalText = copyButton.textContent;
        copyButton.textContent = 'Copied';
        window.setTimeout(function() {
            copyButton.textContent = originalText;
        }, 1600);
    });

    window.addEventListener('click', function(e) {
        const toggleBtn = e.target.closest('#sidebar-toggle');
        const backdrop = e.target.closest('#sidebar-backdrop');
        const sidebar = document.querySelector('.sidebar');
        const backdropEl = document.getElementById('sidebar-backdrop');
        const navLink = e.target.closest('.nav-link, .nav-sub-link');

        if (toggleBtn && sidebar && backdropEl) {
            sidebar.classList.add('active');
            backdropEl.classList.add('active');
        } else if ((backdrop || navLink) && sidebar && backdropEl) {
            sidebar.classList.remove('active');
            backdropEl.classList.remove('active');
        }
    }, true);

    const themeToggleBtn = document.getElementById('theme-toggle');
    const darkIcon = document.getElementById('theme-toggle-dark-icon');
    const lightIcon = document.getElementById('theme-toggle-light-icon');

    function updateIcons() {
        if (document.documentElement.classList.contains('light')) {
            if (darkIcon) darkIcon.style.display = 'block';
            if (lightIcon) lightIcon.style.display = 'none';
        } else {
            if (darkIcon) darkIcon.style.display = 'none';
            if (lightIcon) lightIcon.style.display = 'block';
        }
    }

    updateIcons();

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
            if (document.documentElement.classList.contains('light')) {
                document.documentElement.classList.remove('light');
                localStorage.setItem('theme', 'dark');
            } else {
                document.documentElement.classList.add('light');
                localStorage.setItem('theme', 'light');
            }
            updateIcons();
        });
    }
})();
</script>

@livewireScripts
</body>
</html>
