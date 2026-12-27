<button type="button" class="theme-switch" aria-label="Dark mode" hidden>
    <svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
        <path class="moon-icon" d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/>
        <g class="sun-icon">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>
        </g>
    </svg>
</button>
<script>
    (() => {
        const button = document.currentScript.previousElementSibling;
        const root = document.documentElement;
        button.hidden = false;
        button.setAttribute('aria-pressed', String(root.classList.contains('dark')));
        button.addEventListener('click', () => {
            const dark = root.classList.toggle('dark');
            button.setAttribute('aria-pressed', String(dark));
            try { localStorage.setItem('pos_theme', dark ? 'dark' : 'light'); } catch {}
        });
    })();
</script>
