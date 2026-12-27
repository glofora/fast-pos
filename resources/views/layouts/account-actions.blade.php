@php($user = auth()->user())
<div class="account-actions">
    <div class="account-identity">
        <span class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
        <div>
            <strong title="{{ $user->name }}">{{ $user->name }}</strong>
            <small>{{ $user->role === 'superadmin' ? 'Platform admin' : ucfirst($user->role) }}</small>
        </div>
    </div>
    @include('layouts.demo-switch')
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="account-signout">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M10 4H4v16h6m-1-8h12m-5-5 5 5-5 5"/>
            </svg>
            Sign out
        </button>
    </form>
</div>
