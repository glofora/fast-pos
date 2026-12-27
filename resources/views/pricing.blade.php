<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-public-info title="FastPOS Pricing | Cloud Hosting and Free Self-Hosting" :canonical="url('/pricing')" :description="App\Support\FastPosInfo::PRICING" />
    <style>
        * { box-sizing: border-box; }
        body { background: #141415; color: #ededed; font: 16px/1.6 system-ui, sans-serif; margin: 0; }
        main { max-width: 720px; margin: 0 auto; padding: clamp(32px, 10vh, 100px) 24px; }
        a { color: #6ee7b7; text-underline-offset: 4px; }
        h1 { font-size: clamp(28px, 5vw, 40px); line-height: 1.15; letter-spacing: -.04em; }
        p { color: #b9b9bf; margin: 8px 0 16px; }
        section { margin-top: 16px; padding: 22px; background: #1c1c1f; border-radius: 12px; border: 1px solid #343438; }
        h2 { margin: 0; font-size: 20px; }
        nav { display: flex; flex-wrap: wrap; gap: 8px 18px; }
        footer { margin-top: 40px; padding-top: 18px; border-top: 1px solid #343438; font-size: 14px; }
        footer a { color: #b9b9bf; }
        footer nav { margin-bottom: 8px; }
    </style>
    @include('layouts.header-styles')
</head>
<body>
<x-page-header label="Pricing">
    <a class="site-action" href="{{ url('/') }}">Sign in →</a>
</x-page-header>
<main>

    <h1>FastPOS pricing and hosting</h1>
    <p>FastPOS is open-source point of sale software for retail stores. With either hosting option, you can scan barcodes at checkout, share digital receipts, track stock and review shift sales in your browser.</p>
    <section>
        <h2>Cloud hosting with Glofora</h2>
        <p>Tell us what you sell, how many checkout counters you use and what a busy day looks like at your checkout. Whether you run a single counter or manage several locations, we’ll help you choose a cloud hosting plan that fits your store.</p>
        <p>Our team will help you set up FastPOS in the cloud so you can start using it from your browser without managing a server yourself. As you add products, bring on more staff or open another location, we can review your plan with you and add storage when you need it.</p>
        <a href="{{ App\Support\FastPosInfo::LINKS['Contact'] }}" target="_blank" rel="noopener noreferrer">Talk to us about your store</a>
    </section>
    <section>
        <h2>Self-host for free</h2>
        <p>FastPOS is open source and free to use on your own server. You manage the hosting, updates and backups.</p>
        <a href="{{ App\Support\FastPosInfo::SETUP }}" target="_blank" rel="noopener noreferrer">Read the self-hosting guide on GitHub</a>
    </section>
    <x-public-links />
</main>
</body>
</html>
