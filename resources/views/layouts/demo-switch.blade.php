@if(session('demo_id'))
    <form method="POST" action="{{ url('/demo/switch') }}">
        @csrf
        <button type="submit">
            Switch to {{ session('demo_role') === 'admin' ? 'cashier' : 'admin' }}
        </button>
    </form>
@endif
