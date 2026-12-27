<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FastPOS — Register your store</title>
    <x-public-info :canonical="url('/register-store')" description="Register a new retail store with FastPOS by Glofora and request activation for checkout, inventory and sales reports." />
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
            --color-accent-hov:    #34d399;
            --color-accent-ink:    #071a12;
            --color-accent-text:   #34d399;
            --color-accent-soft:   rgba(16, 185, 129, 0.12);
            --color-danger:        #e5484d;
        }
        body {
            font-family: var(--font-sans);
            background: var(--color-bg);
            color: var(--color-text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .login-card {
            background: var(--color-surface);
            border: 1px solid var(--color-border);
            border-radius: 16px;
            padding: 32px;
            width: 100%;
            max-width: 460px;
        }
        .brand-row {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .brand-mark {
            width: 24px;
            height: 24px;
            border-radius: 6px;
            background: var(--color-accent-soft);
            border: 1px solid rgba(16, 185, 129, 0.28);
            color: var(--color-accent-text);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .logo {
            font-size: 18px;
            font-weight: 600;
            letter-spacing: -0.02em;
            color: var(--color-text);
        }
        .tagline {
            font-size: 13px;
            color: var(--color-muted);
            margin-bottom: 24px;
        }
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

        .success-box {
            background: var(--color-bg-deep);
            border: 1px solid rgba(16, 185, 129, 0.28);
            color: var(--color-text);
            padding: 24px;
            border-radius: 12px;
            font-size: 14px;
            margin-bottom: 20px;
            text-align: center;
        }
        .success-icon {
            width: 40px;
            height: 40px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 12px;
            border-radius: 8px;
            background: var(--color-accent-soft);
            border: 1px solid rgba(16, 185, 129, 0.28);
            color: var(--color-accent-text);
        }
        .success-title {
            color: var(--color-text);
            font-size: 16px;
            font-weight: 600;
            line-height: 1.35;
            margin-bottom: 8px;
        }
        .success-copy {
            color: var(--color-text-secondary);
            font-size: 13px;
            line-height: 1.55;
            margin-bottom: 20px;
        }
        .success-actions {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        .success-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid var(--color-border);
            text-align: center;
            font-size: 13px;
        }
        .btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            background: var(--color-surface2);
            color: var(--color-text);
            text-decoration: none;
            padding: 0 14px;
            border: 1px solid var(--color-border);
            border-radius: 8px;
            font-weight: 500;
            font-size: 13px;
            width: 100%;
            transition: border-color 140ms var(--ease-out), background-color 140ms var(--ease-out);
            gap: 8px;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-secondary:hover { border-color: var(--color-border-strong); }
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 36px;
            background: var(--color-text);
            color: var(--color-bg);
            text-decoration: none;
            padding: 0 14px;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            font-size: 13px;
            width: 100%;
            transition: opacity 140ms var(--ease-out);
            gap: 8px;
            cursor: pointer;
            font-family: inherit;
        }
        .btn-primary:hover { opacity: 0.9; }
        @media (min-width: 480px) {
            .success-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .details-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 50;
            background: rgba(10, 10, 11, 0.72);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .details-modal {
            width: 100%;
            max-width: 520px;
            max-height: calc(100vh - 32px);
            overflow: auto;
            background: var(--color-surface);
            border: 1px solid var(--color-border-strong);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4);
        }
        .modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 16px;
        }
        .modal-title { font-size: 16px; font-weight: 600; color: var(--color-text); }
        .modal-close {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            border: 1px solid var(--color-border);
            background: var(--color-surface2);
            color: var(--color-text-secondary);
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .modal-close:hover { color: var(--color-text); border-color: var(--color-border-strong); }
        .details-list { display: grid; gap: 12px; margin-bottom: 16px; }
        .details-row { display: grid; gap: 4px; padding-bottom: 12px; border-bottom: 1px solid var(--color-border); }
        .details-label { color: var(--color-muted); font-size: 12px; font-weight: 500; }
        .details-value { color: var(--color-text); font-size: 14px; word-break: break-word; font-family: var(--font-mono); }
        .copy-textarea {
            width: 100%;
            min-height: 160px;
            resize: vertical;
            background: var(--color-bg-deep);
            color: var(--color-text);
            border: 1px solid var(--color-border);
            border-radius: 8px;
            padding: 12px;
            font-family: var(--font-mono);
            font-size: 12px;
            line-height: 1.5;
            margin-bottom: 12px;
        }
    </style>
    @livewireStyles
</head>
<body>
    {{ $slot }}
    @livewireScripts
    <script>
        document.addEventListener('click', async function (event) {
            const shareButton = event.target.closest('[data-native-share]');
            if (shareButton) {
                const shareText = shareButton.dataset.shareText || '';
                const fallbackUrl = shareButton.dataset.fallbackUrl || '';

                if (navigator.share) {
                    try {
                        await navigator.share({
                            title: 'FastPOS store registration',
                            text: shareText,
                        });
                        return;
                    } catch (error) {
                        if (error.name === 'AbortError') {
                            return;
                        }
                    }
                }

                if (fallbackUrl.startsWith('mailto:')) {
                    window.location.href = fallbackUrl;
                    return;
                }

                if (fallbackUrl) {
                    window.open(fallbackUrl, '_blank', 'noopener');
                }
            }

            const copyButton = event.target.closest('[data-copy-target]');
            if (copyButton) {
                const target = document.querySelector(copyButton.dataset.copyTarget);
                if (!target) {
                    return;
                }

                target.select();
                target.setSelectionRange(0, target.value.length);

                try {
                    await navigator.clipboard.writeText(target.value);
                } catch (error) {
                    document.execCommand('copy');
                }

                copyButton.textContent = 'Copied';
                window.setTimeout(function () {
                    copyButton.textContent = 'Copy details';
                }, 1600);
            }
        });
    </script>
</body>
</html>
