<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastPOS — Platform admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --font-sans: 'Geist', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
            --ease-out: cubic-bezier(0.22, 1, 0.36, 1);
            --color-bg-deep:       #0f0f10;
            --color-bg:            #141415;
            --color-surface:       #19191b;
            --color-surface2:      #232325;
            --color-border:        rgba(237, 237, 237, 0.08);
            --color-border-strong: rgba(237, 237, 237, 0.16);
            --color-text:          #ededed;
            --color-text-secondary:#a1a1a6;
            --color-muted:         #7a7a80;
            --color-accent:        #10b981;
            --color-accent-text:   #34d399;
            --color-accent-soft:   rgba(16, 185, 129, 0.12);
            --color-warning:       #f59e0b;
            --color-danger:        #e5484d;
        }
        body {
            font-family: var(--font-sans);
            background: var(--color-bg);
            color: var(--color-text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            flex-direction: column;
            gap: 24px;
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
            animation: cardEnter 320ms var(--ease-out) forwards;
        }
        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .login-card h1 { font-size: 21px; line-height: 1.3; letter-spacing: -.03em; margin-bottom: 24px; }
        .form-group { margin-bottom: 16px; }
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
        .form-error {
            color: var(--color-danger);
            font-size: 12px;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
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

        .alert-success {
            background: var(--color-accent-soft);
            border: 1px solid rgba(16, 185, 129, 0.28);
            color: var(--color-accent-text);
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .return-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            margin-top: 20px;
            color: var(--color-muted);
            font-size: 13px;
            text-decoration: none;
            transition: color 140ms var(--ease-out);
        }
        .return-link:hover { color: var(--color-text); }
    </style>
    @include('layouts.header-styles')
</head>
<body>
    <x-page-header label="Platform admin" />
    <div class="login-card">
        <h1>Platform admin sign in</h1>

        @if (session('status'))
            <div class="alert-success">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">Administrator email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-input" placeholder="admin@fastpos.com" required autofocus autocomplete="username">
                @error('email')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <input id="password" type="password" name="password" class="form-input" placeholder="Password" required autocomplete="current-password">
                @error('password')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="captcha">Security check: {{ session('login_captcha_question') }}</label>
                <input id="captcha" type="text" name="captcha" class="form-input" placeholder="Answer" required>
                @error('captcha')
                    <div class="form-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn-submit">Sign in</button>
        </form>

        <a href="/login" class="return-link">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Return to store sign in</span>
        </a>
    </div>
</body>
</html>
