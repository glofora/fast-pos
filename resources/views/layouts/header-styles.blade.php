<style>
    :root { --bar: 68px; }
    .site-head {
        position: sticky;
        top: 0;
        z-index: 3;
        width: 100%;
        flex: none;
        background: #101214;
        color: #c3cad0;
        border-bottom: 1px solid #2b3034;
        font: 14px/1.5 system-ui, sans-serif;
    }
    .site-bar, .site-brand { display: flex; align-items: center; gap: 10px; }
    .site-bar { max-width: 1240px; margin: auto; height: var(--bar); padding-inline: clamp(18px, 4vw, 48px); }
    .site-bar a { text-decoration: none; }
    .site-brand { color: white; font-size: 20px; letter-spacing: -.8px; font-weight: 700; }
    .site-divider { color: #69747d; font-size: 20px; margin-inline: 3px; }
    .site-label { white-space: nowrap; text-overflow: ellipsis; overflow: hidden; }
    .site-action { margin-left: auto; color: #62e6b1; font-weight: 600; white-space: nowrap; }
    .site-action:hover { color: white; }
    @media (max-width: 850px) {
        :root { --bar: 58px; }
        .site-bar, .site-brand { gap: 7px; }
        .site-bar { padding-inline: 14px; }
    }
    @media print { .site-head { display: none; } }
</style>
