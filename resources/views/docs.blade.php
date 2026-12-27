<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-public-info title="FastPOS User Guide | Retail POS Documentation" :canonical="url('/docs')" description="Learn how to set up FastPOS, try the local demo, manage inventory, run checkout, issue receipts and review sales and shifts." />
    @include('docs.styles')
</head>
<body id="top">
<header>
    <div class="bar">
        <a class="brand" href="{{ url('/') }}">
            <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
                <rect width="32" height="32" rx="8" fill="#55e5ae"/>
                <path d="M7 8h18v13H7zM12 25h8M16 21v4M11 12h6" fill="none" stroke="#10251e" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
            </svg>FastPOS
        </a>
        <span class="divider">/</span><span class="label">Docs</span>
        <button id="search" hidden aria-label="Search documentation">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
            <span>Search the guide</span><kbd>/</kbd>
        </button>
        <a class="signin" href="{{ url('/') }}">Sign in <span aria-hidden="true">→</span></a>
    </div>
</header>
<div class="layout">
    <aside>
        <details id="menu" open>
            <summary>Browse documentation</summary>
            <nav aria-label="Guide chapters">
                <h2>Getting started</h2>
                <a href="#top" aria-current="location">Overview</a>
                @foreach ($sections as $id => $title)
                    @if ($id === 'products-and-stock')
                        <h2>Store operations</h2>
                    @elseif ($id === 'platform-administration')
                        <h2>Administration</h2>
                    @endif
                    <a href="#{{ $id }}">{{ $title }}</a>
                @endforeach
            </nav>
        </details>
    </aside>
    <main>
        <div class="eyebrow">Documentation <span>/</span> User guide</div>
        <article>
            {!! $intro !!}
            <nav class="quick" aria-label="Quick start">
                @foreach (['local-demo' => ['Try the demo', 'Local setup and logins', 'M3 4h18v13H3zM8 21h8M12 17v4'], 'store-setup' => ['Set up a store', 'Taxes, staff and printing', 'M4 10v11h16V10M2 10l3-7h14l3 7M2 10h20M9 21v-6h6v6'], 'checkout' => ['Make a sale', 'Checkout and receipts', 'M5 3h14v18l-4-2-3 2-3-2-4 2zM9 8h6M9 12h4']] as $id => [$title, $text, $icon])
                    <a href="#{{ $id }}">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                        <strong>{{ $title }}</strong>{{ $text }}
                    </a>
                @endforeach
            </nav>
            {!! $body !!}
        </article>
        <a href="#top">Back to top ↑</a>
        <x-public-links />
    </main>
</div>
<dialog aria-label="Search the guide">
    <form method="dialog">
        <input type="search" aria-label="Search documentation" placeholder="Search features, shortcuts or setup…" autocomplete="off" autofocus>
        <button>Close</button>
    </form>
    <div id="results"></div>
</dialog>
@include('docs.scripts')
</body>
</html>
