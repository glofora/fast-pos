<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Training store created | FastPOS</title>
    @include('layouts.header-styles')
    <style>
        body { margin:0; background:#101214; color:#edf1ef; font:16px/1.6 system-ui,sans-serif }
        main { max-width:660px; margin:auto; padding:24px }
        section { background:#1b2023; padding:18px; margin:16px 0; border-radius:10px; overflow-wrap:anywhere }
        h2 { margin:0; font-size:18px }
        a { color:#62e6b1 }
    </style>
</head>
<body>
<x-page-header label="Training store" />
<main>
    <h1>Training store #{{ $store->id }} created</h1>
    <p>Verified both accounts, 24 products, 6 categories, 12 customers, 24 purchases, 24 sales and 6 closed shifts.</p>
    <p>Save these private credentials now. They appear only once. Use the regular store login in a separate browser session. Training data persists between visits.</p>
    @foreach($logins as $role => $login)
        <section>
            <h2>{{ ucfirst($role) }}</h2>
            Email <code>{{ $login['email'] }}</code><br>
            Password <code>{{ $login['password'] }}</code>
        </section>
    @endforeach
    <a href="{{ url('/superadmin') }}">Return to platform dashboard</a>
</main>
</body>
</html>
