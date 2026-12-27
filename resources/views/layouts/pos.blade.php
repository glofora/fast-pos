<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastPOS — {{ $pageTitle ?? 'POS terminal' }}</title>
    <script>
        if (localStorage.getItem('pos_theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    @livewireStyles
    <style>
        [x-cloak] { display: none !important; }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --font-sans: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);

            /* Daylight Register (Default — inspired by Square & Lightspeed POS) */
            --color-bg-deep:       #f5f7fa;
            --color-bg:            #eef1f6;
            --color-surface:       #ffffff;
            --color-surface2:      #f1f4f9;
            --color-border:        #dde2eb;
            --color-border-strong: #c4ccda;
            --color-text:          #111827;
            --color-text-secondary:#475467;
            --color-muted:         #667085;

            /* Register Blue Accent + Till Emerald & Warm Amber Signals */
            --color-accent:        #1d4ed8;
            --color-accent-hov:    #1e40af;
            --color-accent-ink:    #ffffff;
            --color-accent-text:   #1d4ed8;
            --color-accent-soft:   rgba(29, 78, 216, 0.08);
            --color-accent-border: rgba(29, 78, 216, 0.28);

            --color-success:       #059669;
            --color-warning:       #b45309;
            --color-warning-ink:   #ffffff;
            --color-danger:        #dc2626;
            --color-row-hover:     #f8fafc;
            --color-backdrop:      rgba(15, 23, 42, 0.45);
            --shadow-card:         0 1px 2px rgba(15, 23, 42, 0.05);
            --shadow-modal:        0 18px 40px rgba(15, 23, 42, 0.16);
        }
        html.dark {
            /* Soft Slate Night Mode */
            --color-bg-deep:       #161a22;
            --color-bg:            #1b202a;
            --color-surface:       #232936;
            --color-surface2:      #2c3343;
            --color-border:        rgba(226, 232, 240, 0.09);
            --color-border-strong: rgba(226, 232, 240, 0.18);
            --color-text:          #f1f5f9;
            --color-text-secondary:#b8c2d2;
            --color-muted:         #8a95a8;

            --color-accent:        #2563eb;
            --color-accent-hov:    #3b82f6;
            --color-accent-ink:    #ffffff;
            --color-accent-text:   #60a5fa;
            --color-accent-soft:   rgba(59, 130, 246, 0.14);
            --color-accent-border: rgba(59, 130, 246, 0.35);

            --color-success:       #34d399;
            --color-warning:       #f59e0b;
            --color-warning-ink:   #161a22;
            --color-danger:        #f87171;
            --color-row-hover:     rgba(255, 255, 255, 0.04);
            --color-backdrop:      rgba(10, 14, 22, 0.68);
            --shadow-card:         0 1px 2px rgba(0, 0, 0, 0.22);
            --shadow-modal:        0 18px 40px rgba(0, 0, 0, 0.42);
        }
        body {
            font-family: var(--font-sans);
            background: var(--color-bg);
            color: var(--color-text);
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            font-size: 14px;
            -webkit-font-smoothing: antialiased;
            user-select: none;
            -webkit-user-select: none;
            -moz-user-select: none;
            -ms-user-select: none;
        }
        input, textarea, select {
            user-select: text !important;
            -webkit-user-select: text !important;
            -moz-user-select: text !important;
            -ms-user-select: text !important;
        }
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
            padding: 3px 5px;
            border-radius: 4px;
            background: var(--color-surface2);
            border: 1px solid var(--color-border-strong);
            color: var(--color-text-secondary);
        }
        .till-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--color-success);
            display: inline-block;
            flex-shrink: 0;
        }

        .pos-topbar {
            height: 48px;
            background: var(--color-surface);
            border-bottom: 1px solid var(--color-border);
            padding: 0 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }
        .pos-brand {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--color-text);
            text-decoration: none;
        }
        .pos-brand-mark {
            width: 20px;
            height: 20px;
            border-radius: 5px;
            background: var(--color-accent-soft);
            border: 1px solid var(--color-accent-border);
            color: var(--color-accent-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pos-topbar-links {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .topbar-link {
            color: var(--color-text-secondary);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            height: 30px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid var(--color-border);
            background: var(--color-surface);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out);
        }
        .topbar-link:hover {
            background: var(--color-surface2);
            border-color: var(--color-border-strong);
            color: var(--color-text);
        }
        .pos-main { flex: 1; overflow: hidden; }

        /* Shared controls */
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
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out), transform 120ms var(--ease-out), opacity 140ms var(--ease-out);
            text-decoration: none;
            font-family: inherit;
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

        .btn-warning {
            background: var(--color-warning);
            color: var(--color-warning-ink);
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
            transition: border-color 140ms var(--ease-out);
        }
        textarea.form-input { height: auto; padding: 8px 12px; }
        .form-input:focus { border-color: var(--color-accent); }
        .form-input::placeholder { color: var(--color-muted); }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--color-text-secondary);
            margin-bottom: 6px;
        }
        .form-error { color: var(--color-danger); font-size: 12px; margin-top: 4px; display: block; }

        .alert {
            padding: 10px 14px;
            border-radius: 8px;
            margin-bottom: 12px;
            font-size: 13px;
            border: 1px solid var(--color-border);
        }
        .alert-success { background: rgba(76, 195, 138, 0.1); border-color: rgba(76, 195, 138, 0.28); color: var(--color-success); }
        .alert-error   { background: rgba(229, 72, 77, 0.1); border-color: rgba(229, 72, 77, 0.28); color: var(--color-danger); }
        .alert-warning { background: rgba(245, 158, 11, 0.1); border-color: rgba(245, 158, 11, 0.28); color: var(--color-warning); }

        .text-muted { color: var(--color-muted); }
        .text-success { color: var(--color-success); }
        .text-danger { color: var(--color-danger); }
        .text-accent { color: var(--color-accent-text); }

        .card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 12px;
            padding: 20px;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            border: 1px solid var(--color-border);
            background: var(--color-surface2);
            color: var(--color-text-secondary);
        }
        .tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
        .tbl th {
            background: var(--color-bg-deep);
            padding: 10px 12px;
            text-align: left;
            font-size: 12px;
            font-weight: 500;
            color: var(--color-muted);
            border-bottom: 1px solid var(--color-border);
        }
        .tbl td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--color-border);
            font-variant-numeric: tabular-nums;
        }
        .tbl tbody tr:last-child td { border-bottom: none; }

        .modal-overlay {
            position: fixed;
            inset: 0;
            background: var(--color-backdrop);
            z-index: 50;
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
            box-shadow: var(--shadow-modal);
        }

        /* Print Styles */
        @media print {
            body * { visibility: hidden; }
            #print-receipt, #print-receipt * { visibility: visible; }
            #print-receipt { position: absolute; top: 0; left: 0; }
        }
        @media print and (max-width: 80mm) {
            @page { size: 80mm auto; margin: 0; }
            body { width: 80mm; }
        }
        @media print and (max-width: 58mm) {
            @page { size: 58mm auto; margin: 0; }
            body { width: 58mm; }
        }

        @media (max-width: 640px) {
            .pos-topbar { padding: 0 12px !important; }
            .pos-topbar-links { gap: 6px !important; }
            .topbar-link { font-size: 12px !important; padding: 0 8px !important; height: 28px !important; }
            .topbar-username { display: none !important; }
        }
        @media (max-width: 390px) {
            .pos-topbar { padding: 0 6px !important; }
            .pos-brand, .pos-topbar-links { gap: 4px !important; }
            .topbar-link { padding: 0 5px !important; white-space: nowrap; }
            .topbar-admin svg { display: none; }
        }
    </style>
</head>
<body>
<div class="pos-topbar">
    <span class="pos-brand">
        <span class="pos-brand-mark" aria-hidden="true">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="12" rx="2"/>
                <path d="M7 20h10M9 16v4M15 16v4"/>
            </svg>
        </span>
        <span>FastPOS</span>
        <x-source-link />
    </span>
    <div class="pos-topbar-links">
        @auth
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" class="topbar-link topbar-admin">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                    Admin
                </a>
            @endif
            <a href="{{ route('shift.index') }}" class="topbar-link">
                <span class="till-dot" aria-hidden="true"></span>
                Shift
            </a>
            <button type="button" id="pos-theme-toggle" class="topbar-link" style="padding:0 8px; cursor:pointer;" title="Switch counter theme" aria-label="Switch counter theme">
                <svg id="pos-theme-dark-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                <svg id="pos-theme-light-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
            </button>
            <span class="topbar-username" style="color:var(--color-muted); font-size:13px; padding: 0 4px;">{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="topbar-link" style="cursor:pointer;">Sign out</button>
            </form>
        @endauth
    </div>
</div>
<div class="pos-main">
    {{ $slot }}
</div>

{{-- Hidden receipt iframe for direct/fast thermal print --}}
<iframe id="print-frame" style="display:none;" title="Receipt Print"></iframe>

<script>
(function() {
    let isConfirmed = false;

    const style = document.createElement('style');
    style.innerHTML = `
        .custom-dialog-overlay {
            position: fixed;
            inset: 0;
            background: var(--color-backdrop);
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
            box-shadow: var(--shadow-modal);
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

    const posThemeBtn = document.getElementById('pos-theme-toggle');
    const posDarkIcon = document.getElementById('pos-theme-dark-icon');
    const posLightIcon = document.getElementById('pos-theme-light-icon');

    function updatePosThemeIcons() {
        const isDark = document.documentElement.classList.contains('dark');
        if (posDarkIcon) posDarkIcon.style.display = isDark ? 'none' : 'block';
        if (posLightIcon) posLightIcon.style.display = isDark ? 'block' : 'none';
    }

    updatePosThemeIcons();

    if (posThemeBtn) {
        posThemeBtn.addEventListener('click', function() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('pos_theme', isDark ? 'dark' : 'light');
            updatePosThemeIcons();
        });
    }
})();
</script>

@livewireScripts
</body>
</html>
