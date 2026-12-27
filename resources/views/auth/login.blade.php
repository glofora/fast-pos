<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <x-public-info title="FastPOS | Open-Source Retail POS Software for Stores" :canonical="url('/')" :description="App\Support\FastPosInfo::DESCRIPTION" />
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --font-sans: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Menlo, monospace;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
            --color-bg-deep:       #0f0f10;
            --color-bg:            #141415;
            --color-surface:       #19191b;
            --color-surface2:      #232325;
            --color-border:        rgba(237, 237, 237, 0.08);
            --color-border-strong: rgba(237, 237, 237, 0.16);
            --color-text:          #ededed;
            --color-text-secondary:#a1a1a6;
            --color-muted:         #a1a1a6;
            --color-accent:        #10b981;
            --color-accent-text:   #34d399;
            --color-accent-soft:   rgba(16, 185, 129, 0.12);
            --color-danger:        #ff8589;
        }
        body {
            font-family: var(--font-sans);
            background: var(--color-bg);
            color: var(--color-text);
            min-height: 100vh;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 32px;
            padding: 0 0 24px;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .login-card {
            width: calc(100% - 32px);
            margin-block: auto;
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            padding: 32px;
            max-width: 400px;
        }
        .login-card h1 { font-size: 21px; line-height: 1.3; letter-spacing: -.03em; margin-bottom: 24px; }
        .form-label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: var(--color-text-secondary);
            margin-bottom: 6px;
        }
        .form-input {
            width: 100%;
            height: 38px;
            padding: 0 12px;
            background: var(--color-surface2);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            color: var(--color-text);
            font-size: 14px;
            font-family: inherit;
            outline: none;
            transition: border-color 140ms var(--ease-out);
        }
        .form-input:focus { border-color: var(--color-accent); }
        .form-input::placeholder { color: var(--color-muted); }
        .form-group { margin-bottom: 16px; }
        .form-error { color: var(--color-danger); font-size: 12px; margin-top: 4px; }
        .btn-submit {
            width: 100%;
            height: 40px;
            background: var(--color-text);
            color: var(--color-bg);
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            font-family: inherit;
            margin-top: 8px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.12);
            transition: opacity 140ms var(--ease-out), transform 120ms var(--ease-out);
        }
        .btn-submit:hover { opacity: 0.9; }
        .btn-submit:active { transform: scale(0.98); }
        .btn-submit:focus-visible { outline: 2px solid var(--color-accent); outline-offset: 2px; }

        .status-alert {
            background: var(--color-accent-soft);
            border: 1px solid rgba(16, 185, 129, 0.28);
            color: var(--color-accent-text);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
        }
        .register-row {
            margin-top: 20px;
            text-align: center;
            font-size: 13px;
            color: var(--color-muted);
        }
        .register-row a {
            color: var(--color-accent-text);
            text-decoration: none;
            font-weight: 500;
            margin-left: 4px;
        }
        .register-row a:hover { text-decoration: underline; }

        @media (max-width: 420px) { .login-card { padding: 22px; } }
        .public-links {
            padding-inline: 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 8px 20px;
            font-size: 12px;
        }
        .public-links nav {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 4px 18px;
        }
        .public-links a { padding-block: 5px; color: var(--color-text-secondary); text-decoration: none; }
        .public-links a:hover, .public-links a:focus-visible { color: var(--color-accent-text); text-decoration: underline; }
    </style>
    @include('layouts.header-styles')
</head>
<body>
    <x-page-header label="Sign in" />
    <main class="login-card">
        <h1>Sign in to your store register</h1>

        @if (session('status'))
            <div class="status-alert">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-group">
                <label class="form-label" for="email">Email address</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" required autofocus autocomplete="username">
                @error('email') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="form-input" required autocomplete="current-password">
                @error('password') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="captcha">Security check: {{ session('login_captcha_question') }}</label>
                <input id="captcha" type="text" name="captcha" class="form-input" placeholder="Answer" required>
                @error('captcha') <div class="form-error">{{ $message }}</div> @enderror
            </div>
            <button type="submit" class="btn-submit">Sign in</button>
        </form>

        <div class="register-row">
            <span>New store?</span>
            <a href="/register-store">Register your store</a>
            <span aria-hidden="true"> · </span><a href="{{ url('/demo') }}">Try Demo</a>
        </div>

    </main>
    <x-public-links />
</body>
</html>
