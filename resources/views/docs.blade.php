<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-public-info title="FastPOS User Guide | Retail POS Documentation" :canonical="url('/docs')" description="Learn how to set up FastPOS, try the local demo, manage inventory, run checkout, issue receipts and review sales and shifts." />
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #141415; color: #d2d2d7; font: 16px/1.65 system-ui, sans-serif; }
        main { max-width: 860px; margin: auto; padding: 40px clamp(16px, 4vw, 32px); overflow-wrap: anywhere; }
        a { color: #6ee7b7; text-underline-offset: 4px; }
        a:hover { color: white; }
        h1, h2, h3, strong { color: #fafafa; }
        h1 { font-size: clamp(30px, 5vw, 44px); line-height: 1.15; letter-spacing: -.04em; }
        h2 { margin-top: 2em; padding-top: 1em; border-top: 1px solid #39393e; scroll-margin-top: 12px; }
        h1 + p { line-height: 2.1; font-size: 15px; }
        ol, ul { padding-left: 1.4em; }
        li + li { margin-top: .6em; }
        img { display: block; width: 100%; height: auto; border-radius: 10px; }
        code { font-size: .92em; color: #c5f5e0; }
        pre { background: #202023; padding: 16px; border-radius: 10px; white-space: pre-wrap; }
        table { display: block; overflow-x: auto; border-collapse: collapse; font-size: 15px; }
        th, td { text-align: left; padding: 12px; border: 1px solid #39393e; vertical-align: top; }
        th { color: white; background: #232325; }
        td:first-child { min-width: 7em; }
        td code { white-space: nowrap; }
        footer { margin-top: 32px; padding-top: 20px; border-top: 1px solid #39393e; font-size: 14px; }
        nav { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-bottom: 10px; }
    </style>
</head>
<body>
<main id="top">
    <a href="{{ url('/') }}">← FastPOS sign in</a>
    <article>{!! $guide !!}</article>
    <a href="#top">Back to top ↑</a>
    <x-public-links />
</main>
</body>
</html>
