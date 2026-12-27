<style>
    :root { --bar:48px; color-scheme:light; }
    html.dark { color-scheme:dark; }
    .site-head, .pos-topbar { background:var(--color-surface); color:var(--color-text-secondary); border-bottom:1px solid var(--color-border); font-family:var(--font-sans); }
    .site-bar { max-width:none; padding-inline:16px; }
    .site-brand, .pos-brand, .sidebar-logo { color:var(--color-text); font-size:16px; font-weight:650; letter-spacing:-.025em; gap:8px; }
    .site-brand svg { width:24px; height:24px; }
    .site-brand rect { fill:var(--color-accent); }
    .site-brand path { stroke:var(--color-accent-ink); }
    .sidebar-mark, .pos-brand-mark { width:24px; height:24px; border-radius:6px; background:var(--color-accent); color:var(--color-accent-ink); border:none; }
    .sidebar-mark svg, .pos-brand-mark svg { width:17px; height:17px; }
    .pos-topbar-links .topbar-link { border-radius:8px; height:34px; }
    .site-divider { color:var(--color-muted); }
    .site-label { font-size:13px; font-weight:500; }
    .account-actions { display:grid; gap:8px; }
    .account-identity { display:flex; align-items:center; gap:10px; padding-bottom:4px; }
    .account-identity div { min-width:0; }
    .account-identity strong, .account-identity small { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .account-identity strong { color:var(--color-text); font-size:13px; font-weight:600; }
    .account-identity small { color:var(--color-text-secondary); font-size:12px; }
    .account-avatar { display:grid; place-items:center; width:32px; height:32px; flex:none; border-radius:50%; background:var(--color-accent-soft); color:var(--color-accent-text); font-weight:600; }
    .account-actions form { margin:0; }
    .account-actions button, #theme-toggle, #pos-theme-toggle, #sidebar-toggle, #sidebar-close {
        background:var(--color-surface); border:1px solid var(--color-border); color:var(--color-text-secondary);
        height:34px; min-width:34px; border-radius:8px; font:500 13px var(--font-sans); cursor:pointer;
        display:inline-flex; align-items:center; justify-content:center; gap:7px;
    }
    .account-actions button { width:100%; }
    .account-actions button:hover, #theme-toggle:hover, #pos-theme-toggle:hover, #sidebar-toggle:hover, #sidebar-close:hover {
        background:var(--color-surface2); color:var(--color-text); border-color:var(--color-border-strong);
    }
    .account-actions .account-signout:hover { color:var(--color-danger); }
    .account-actions form:first-of-type:not(:last-child) button { color:var(--color-accent-text); background:var(--color-accent-soft); border-color:var(--color-accent-border); }
    #register-account { position:fixed; inset:54px 10px auto auto; margin:0; width:min(248px, 94vw); padding:16px; background:var(--color-surface); border:1px solid var(--color-border); border-radius:14px; box-shadow:var(--shadow-modal); }
    .account-trigger { cursor:pointer; font-family:inherit; }
    .account-trigger .topbar-username { max-width:16vw; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    @media (max-width:360px) {
        .pos-brand > span:nth-child(2) { display:none; }
    }
    @media (max-width:600px) {
        .site-bar { gap:6px; padding-inline:8px; }
        .site-brand { gap:5px; }
        .site-bar .site-divider { margin:0; }
        .site-bar:has(.pos-topbar-links) :is(.site-label,.site-divider) { display:none; }
    }
</style>
