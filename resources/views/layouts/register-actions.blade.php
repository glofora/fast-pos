<div class="pos-topbar-links">
    @auth
        @if(auth()->user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" class="topbar-link topbar-admin">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Admin
            </a>
        @endif
        @unless(request()->routeIs('shift.index'))
            <a href="{{ route('shift.index') }}" class="topbar-link">
                <span class="till-dot" aria-hidden="true"></span>
                Shift
            </a>
        @endunless
        <button type="button" id="pos-theme-toggle" class="topbar-link" style="padding:0 8px; cursor:pointer;" title="Switch counter theme" aria-label="Switch counter theme">
            <svg id="pos-theme-dark-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            <svg id="pos-theme-light-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
        </button>
        <span class="topbar-username" style="color:var(--color-muted); font-size:13px; padding: 0 4px;">{{ auth()->user()->name }}</span>
        @include('layouts.demo-switch')
        <form method="POST" action="{{ route('logout') }}" style="display:inline;">
            @csrf
            <button type="submit" class="topbar-link" style="cursor:pointer;">Sign out</button>
        </form>
    @endauth
</div>
