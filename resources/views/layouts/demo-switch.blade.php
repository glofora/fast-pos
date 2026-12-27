@if(session('demo_id'))
    <form method="POST" action="{{ url('/demo/switch') }}" style="display:inline">
        @csrf
        <button type="submit" style="color:inherit;background:transparent;border:1px solid currentColor;border-radius:6px;padding:6px 10px;cursor:pointer">
            Switch to {{ session('demo_role') === 'admin' ? 'cashier' : 'admin' }}
        </button>
    </form>
@endif
