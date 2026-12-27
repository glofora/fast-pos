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
        summary { cursor:pointer; color:#62e6b1; padding:8px 0 }
        .item[hidden] { display:none }
        .item small { display:block }
        .row input[type=number] { flex:none }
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
                <details>
                    <summary>View transactions</summary>
                    @foreach($demo['sales'] as [$customer, $amount, $payment, $shift])
                        <div class="row item"><span>{{ $customer }} · {{ $payment }} <small>Shift #{{ $shift }}</small></span><strong>₹{{ $amount }}</strong></div>
                    @endforeach
                </details>
                <details>
                    <summary>Shifts ({{ count($demo['shifts']) }})</summary>
                    @foreach(array_reverse($demo['shifts'], true) as $index => $shift)
                        <div class="row item">
                            <span>Shift #{{ $index + 1 }} · {{ $loop->first && $demo['open'] ? 'Open' : 'Closed' }}
                                <small>{{ $shift['sales'] }} sales · ₹{{ $shift['cash'] }} cash</small>
                            </span>
                            <strong>₹{{ $shift['revenue'] }}</strong>
                        </div>
                    @endforeach
                </details>
                <details>
                    <summary>Purchases ({{ count($demo['purchases']) }})</summary>
                    @foreach($demo['purchases'] as [$id, $qty])
                        <div class="row item">
                            <span>{{ $products[$id][0] }} <small>{{ $qty }} units × ₹{{ $products[$id][4] }}</small></span>
                            <strong>₹{{ $qty * $products[$id][4] }}</strong>
                        </div>
                    @endforeach
                </details>
                <details>
                    <summary>Customers ({{ count($customers) - 1 }})</summary>
                    @foreach(array_slice($customers, 1) as $name)
                        <div class="row item">{{ $name }} <span>₹{{ collect($demo['sales'])->where(0, $name)->sum(1) }} spent</span></div>
                    @endforeach
                </details>
            </section>
            <section>
                <h2>Inventory ({{ count($products) }})</h2>
                @include('demo-category-filter')
                @foreach($products as $i => [$name, $price, $category])
                    <form method="post" class="row item" data-category="{{ $category }}">
                        @csrf
                        <input type="hidden" name="product" value="{{ $i }}">
                        <span>{{ $name }} · {{ $demo['stock'][$i] }} in stock <small>{{ $category }} · ₹{{ $price }}</small></span>
                        <button name="action" value="restock">Add 10</button>
                    </form>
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
                    @include('demo-category-filter')
                    <form method="post" id="cart">
                        @csrf
                        @foreach($products as $i => [$name, $price, $category])
                            <label class="row item" data-category="{{ $category }}">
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
    @if($demo && ($demo['role'] === 'Admin' || $demo['open']))
        <script>
            document.querySelector('#filter').onchange = event => {
                const category = event.target.value;
                for (const row of document.querySelectorAll('[data-category]')) {
                    row.hidden = category !== '' && row.dataset.category !== category;
                }
            };
        </script>
    @endif
</main>
</body>
</html>
