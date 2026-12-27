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
        <section class="login">
            <h1>Try FastPOS</h1>
            <p>Explore a sample store as an admin or cashier. Your private demo store resets after 30 minutes. Use only the demo credentials below.</p>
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
</main>
</body>
</html>
