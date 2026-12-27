<script>
    try {
        document.documentElement.classList.toggle('dark', localStorage.getItem('pos_theme') === 'dark');
    } catch {}
</script>
<style>
    @include('layouts.register-colors')
    :root { color-scheme: light; }
    html.dark { color-scheme: dark; }
    .site-head { background: var(--color-surface); border-color: var(--color-border); color: var(--color-text-secondary); }
    .site-brand, .site-action:hover { color: var(--color-text); }
    .site-brand rect { fill: var(--color-accent); }
    .site-brand path { stroke: var(--color-accent-ink); }
    .site-divider { color: var(--color-muted); }
    .site-action { color: var(--color-accent-text); margin-left: 4px; }
    .theme-switch[hidden] { display: none; }
    .theme-switch {
        display: grid; place-items: center; flex: none; width: 36px; height: 36px; margin-left: auto;
        background: var(--color-surface); color: var(--color-text-secondary); cursor: pointer;
        border: 1px solid var(--color-border); border-radius: 8px; padding: 0;
    }
    .theme-switch:hover { background: var(--color-surface2); border-color: var(--color-border-strong); }
    .dark .moon-icon, html:not(.dark) .sun-icon { display: none; }
    @media (max-width: 400px) {
        .site-bar { gap: 5px; padding-inline: 8px; }
        .site-brand { font-size: 16px; gap: 4px; }
        .site-brand svg { width: 24px; }
        .site-divider, .site-label { display: none; }
    }
</style>
