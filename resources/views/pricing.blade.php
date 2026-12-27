<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FastPOS hosted plans and pricing | Glofora</title>
    <x-public-info :canonical="url('/pricing')" :description="App\Support\FastPosInfo::PRICING" />
    <style>
        * { box-sizing: border-box; }
        body { background: #141415; color: #ededed; font: 16px/1.6 system-ui, sans-serif; margin: 0; }
        main { max-width: 720px; margin: 0 auto; padding: clamp(32px, 10vh, 100px) 24px; }
        a { color: #6ee7b7; text-underline-offset: 4px; }
        h1 { font-size: clamp(28px, 5vw, 40px); line-height: 1.15; letter-spacing: -.04em; }
        p, small { color: #b9b9bf; }
        dl { margin: 32px 0; padding: 0 20px; background: #1c1c1f; border-radius: 12px; border: 1px solid #343438; }
        dl div { display: flex; gap: 8px; align-items: baseline; justify-content: space-between; padding: 20px 0; }
        dl div + div { border-top: 1px solid #343438; }
        dt { font-weight: 600; }
        dd { margin: 0; text-align: right; }
        strong { color: #6ee7b7; font-size: 24px; }
        nav { display: flex; flex-wrap: wrap; gap: 8px 18px; }
        footer { margin-top: 40px; padding-top: 18px; border-top: 1px solid #343438; font-size: 14px; }
        footer a { color: #b9b9bf; }
        footer nav { margin-bottom: 8px; }
    </style>
</head>
<body>
<main>
    <a href="{{ url('/') }}">← FastPOS sign in</a>
    <h1>FastPOS hosted plans</h1>
    <p>Run checkout, track stock and review sales from your browser. These prices apply to the service hosted by Glofora.</p>
    <dl>
        <div><dt>Starter</dt><dd><strong>Free</strong></dd></div>
        <div><dt>Store</dt><dd>From <strong>${{ App\Support\FastPosInfo::STORE_MONTHLY_USD }}</strong> USD / month</dd></div>
    </dl>
    <nav aria-label="Store setup">
        <a href="{{ url('/register-store') }}">Register a store</a>
        <a href="{{ App\Support\FastPosInfo::LINKS['Contact'] }}">Ask about plans</a>
    </nav>
    <x-public-links />
</main>
</body>
</html>
