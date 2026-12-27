{{-- Account forms on installations deployed without a Vite build. --}}
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #141415; color: #d2d2d7; font: 15px/1.6 system-ui, sans-serif; }
    h1, h2 { color: white; font-size: 21px; margin: 0 0 12px; }
    a { color: #62e6b1; }
    .flex, .inline-flex { display: flex; align-items: center; gap: 12px; }
    .flex-col { flex-direction: column; justify-content: center; }
    .hidden { display: none; }
    .site-bar svg:not(.site-brand svg) { width: 18px; height: 18px; }
    .site-bar button { padding: 6px; background: #202427; color: white; }
    .site-bar button div:first-child { max-width: 20vw; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    nav > .block { padding: 16px; background: #202427; }
    nav a { display: block; }
    .site-bar .site-brand { display: flex; }
    .relative { position: relative; }
    .absolute { position: absolute; right: 0; min-width: 150px; background: #24282c; padding: 12px; }
    .fixed { position: fixed; inset: 0; z-index: 15; background: #0009; overflow: auto; }
    .fixed .absolute { display: none; }
    .flex-col > .w-full, main section, .fixed > .bg-white {
        width: min(440px, 92%); margin: 24px auto; padding: 24px; border-radius: 14px;
        background: #1b1d20; border: 1px solid #34373a;
    }
    main section, .min-h-screen > header { width: min(760px, 92%); margin: 24px auto; }
    label { display: block; margin: 16px 0 6px; }
    input, button { font: inherit; padding: 9px 14px; border-radius: 8px; }
    input { width: 100%; background: #24282c; border: 1px solid #46494e; color: white; }
    button { cursor: pointer; border: 0; background: #62e6b1; color: #10251e; }
    main button, .mt-4 { margin-top: 16px; }
    .bg-red-600 { background: #fca5a5; }
    ul { color: #ffadad; }
    @media (min-width: 640px) {
        .sm\:hidden { display: none; }
        .sm\:flex { display: flex; }
    }
</style>
