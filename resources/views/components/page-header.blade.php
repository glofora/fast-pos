@props(['label'])
<header class="site-head">
    <div class="site-bar">
        {{ $leading ?? '' }}
        <a class="site-brand" href="{{ url('/') }}">
            <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden="true">
                <rect width="32" height="32" rx="8" fill="#55e5ae"/>
                <path d="M7 8h18v13H7zM12 25h8M16 21v4M11 12h6" fill="none" stroke="#10251e" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
            </svg>FastPOS
        </a>
        <span class="site-divider" aria-hidden="true">/</span>
        <span class="site-label">{{ $label }}</span>
        {{ $slot }}
    </div>
</header>
