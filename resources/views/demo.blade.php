<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>FastPOS | Live demo</title>
    @include('layouts.header-styles')
    <style>
        * { box-sizing: border-box }
        body { background:#101214; color:#edf1ef; font:15px/1.55 system-ui,sans-serif; margin:0; color-scheme:dark }
        main { max-width:840px; padding:24px 16px; margin:auto }
        h1,h2 { letter-spacing:-.035em; margin:0 0 12px }
        h2 { font-size:20px }
        a,output, [role=status] { color:#62e6b1 }
        p, small { color:#bbc6c4 }
        section { background:#191d20; padding:20px; border:1px solid #30383a; border-radius:14px; margin:16px 0 }
        .login { max-width:460px; margin:4vh auto }
        label { display:block; margin:12px 0 }
        input,select,button { font:inherit; border-radius:8px; padding:9px 12px; border:1px solid #40474b; background:#22282c }
        input,select { display:block; width:100%; margin-top:5px }
        button { cursor:pointer }
        button:hover { border-color:#62e6b1 }
        .primary { color:#10251e; background:#62e6b1; font-weight:650 }
        .row { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px }
        .item { padding:10px 0; border-top:1px solid #30383a }
        .item input { width:76px; margin:0 }
        .grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(215px,100%),1fr)); gap:0 20px }
        output { font-size:22px; font-weight:600 }
    </style>
</head>
<body>
<x-page-header label="Demo"><a class="site-action" href="{{ url('/docs#live-demo') }}">Docs →</a></x-page-header>
<main>
    @if(session('demoMessage') || $errors->any())
        <p role="status">{{ session('demoMessage') ?? $errors->first() }}</p>
    @endif
    @if(!$demo)
        <section class="login">
            <h1>Try FastPOS</h1>
            <p>Explore a sample store as an admin or cashier. This simulation resets after 30 minutes. Use only the demo credentials below.</p>
            <div class="row">
                @foreach($roles as $email => $role)
                    <button type="button" data-email="{{ $email }}">{{ $role }}</button>
                @endforeach
            </div>
            <form method="post" autocomplete="off">
                @csrf
                <label>Demo email<input type="email" name="email" required value="{{ array_key_first($roles) }}"></label>
                <label>Demo password<input name="password" type="password" autocomplete="new-password" required value="{{ $password }}"></label>
                <button name="action" value="login" class="primary">Sign in to demo</button>
            </form>
            <p>Admin: admin@pos.test<br>Cashier: cashier@pos.test<br>Password: <code>{{ $password }}</code></p>
            <a href="{{ url('/') }}">Return to store sign in</a>
        </section>
        <script>
            document.querySelectorAll('[data-email]').forEach(button => {
                button.onclick = () => {
                    document.querySelector('[name=email]').value = button.dataset.email;
                    document.querySelector('[name=password]').value = @js($password);
                };
            });
        </script>
    @else
        <form method="post" class="row">
            @csrf
            <h1>{{ $demo['role'] }} demo</h1>
            <button name="action" value="switch">Switch to {{ $demo['role'] === 'Admin' ? 'cashier' : 'admin' }}</button>
            <button name="action" value="exit">End demo</button>
        </form>
        <p>Sample store · No real payments · Resets in {{ ceil(($demo['expires'] - now()->timestamp) / 60) }} min</p>
        @if($demo['role'] === 'Admin')
            <section>
                <h2>Sales overview</h2>
                <p>{{ count($demo['sales']) }} sales · ₹{{ array_sum(array_column($demo['sales'], 1)) }} revenue</p>
                @foreach($demo['sales'] as [$customer, $amount, $payment])
                    <div class="row item"><span>{{ $customer }} · {{ $payment }}</span><strong>₹{{ $amount }}</strong></div>
                @endforeach
            </section>
            <section>
                <h2>Inventory</h2>
                @foreach($products as $i => [$name, $price])
                    <form method="post" class="row item">
                        @csrf
                        <input type="hidden" name="product" value="{{ $i }}">
                        <span>{{ $name }} · {{ $demo['stock'][$i] }} in stock</span>
                        <button name="action" value="restock">Add 10</button>
                    </form>
                @endforeach
            </section>
            <section>
                <h2>Customers</h2>
                @foreach(array_slice($customers, 1) as $name)
                    <div class="row item">{{ $name }} <span>₹{{ collect($demo['sales'])->where(0, $name)->sum(1) }} spent</span></div>
                @endforeach
            </section>
        @else
            <section>
                <form method="post" class="row">
                    @csrf
                    @if($demo['open'])
                        <strong>Cash sales ₹{{ $demo['cash'] }}</strong>
                        <button name="action" value="close">Close shift</button>
                    @else
                        <strong>Start with an empty drawer</strong>
                        <button name="action" value="open" class="primary">Open shift</button>
                    @endif
                </form>
            </section>
            @if($demo['open'])
                <section>
                    <h2>New sale</h2>
                    <form method="post" id="cart">
                        @csrf
                        @foreach($products as $i => [$name, $price])
                            <label class="row item">
                                <span>{{ $name }} · ₹{{ $price }} <small>({{ $demo['stock'][$i] }} left)</small></span>
                                <input type="number" data-price="{{ $price }}" name="qty[{{ $i }}]" min="0" max="{{ min(999, $demo['stock'][$i]) }}" value="0" required>
                            </label>
                        @endforeach
                        <div class="grid">
                            <label>Customer<select name="customer">@foreach($customers as $name)<option>{{ $name }}</option>@endforeach</select></label>
                            <label>Payment<select name="payment"><option>Cash</option><option>Card</option><option>UPI</option></select></label>
                        </div>
                        <div class="row"><output>₹0</output><button name="action" value="checkout" class="primary">Complete sample sale</button></div>
                    </form>
                </section>
                <script>
                    const cart = document.querySelector('#cart');
                    cart.oninput = () => {
                        const total = [...cart.querySelectorAll('[data-price]')].reduce((sum, field) => sum + Number(field.value) * field.dataset.price, 0);
                        cart.querySelector('output').textContent = '₹' + total;
                    };
                </script>
            @endif
        @endif
    @endif
</main>
</body>
</html>
