<style>
    :root { color-scheme: dark; --line: #2b3034; --muted: #a4adb6; --mint: #62e6b1; --bar: 68px; }
    * { box-sizing: border-box; }
    html { scroll-padding-top: calc(var(--bar) + 22px); }
    body { margin: 0; background: #101214; color: #c3cad0; font: 16px/1.7 system-ui, sans-serif; }
    a { color: var(--mint); text-underline-offset: 4px; }
    a:hover, strong, h1, h2, h3 { color: #f6f8fa; }
    button, input { font: inherit; color: inherit; }
    button, summary { cursor: pointer; }
    button, kbd { background: #1a1e21; border: 1px solid #343b40; border-radius: 7px; padding: 5px 10px; }
    button:hover { border-color: var(--mint); }
    :focus-visible { outline: 2px solid var(--mint); outline-offset: 2px; }
    header { position: sticky; top: 0; z-index: 3; background: #101214; border-bottom: 1px solid var(--line); }
    .bar, .layout { max-width: 1240px; margin: auto; padding-inline: clamp(18px, 4vw, 48px); }
    .bar, .brand, #search:not([hidden]), dialog form { display: flex; align-items: center; gap: 10px; }
    .bar { height: var(--bar); font-size: 14px; }
    .bar a, nav a, #results a { text-decoration: none; }
    .brand { font-size: 20px; letter-spacing: -.8px; font-weight: 700; color: white; }
    .divider { color: #535b61; font-size: 20px; margin-inline: 3px; }
    .signin { margin-left: auto; font-weight: 600; }
    #search { margin-left: auto; width: min(32vw,350px); font-size: 14px; color: var(--muted); }
    kbd { margin-left: auto; padding: 1px 6px; font-size: 12px; }
    .layout { display: grid; grid-template-columns: 246px minmax(0, 1fr); gap: clamp(36px, 6vw, 90px); }
    aside { border-right: 1px solid var(--line); }
    details { position: sticky; top: calc(var(--bar) + 1px); padding: 40px 24px 32px 0; max-height: calc(100dvh - var(--bar)); overflow: auto; }
    summary { display: none; }
    aside h2, .eyebrow { font-size: 12px; letter-spacing: .09em; text-transform: uppercase; font-weight: 650; }
    aside h2 { margin: 28px 10px 9px; color: var(--muted); }
    aside h2:first-child { margin-top: 0; }
    aside a { display: block; padding: 7px 11px; font-size: 14px; border-radius: 7px; }
    aside a, footer a { color: #b9c1c9; }
    aside a:hover, #results a:hover, #results a:focus { background: #202529; }
    aside a[aria-current] { background: #17332b; color: var(--mint); font-weight: 600; }
    main { padding-block: 42px; min-width: 0; max-width: 800px; overflow-wrap: anywhere; }
    .eyebrow { color: var(--mint); }
    .eyebrow span { margin-inline: 7px; color: #778089; }
    h1, h2, h3 { line-height: 1.25; letter-spacing: -.035em; }
    h1 { font-size: clamp(32px, 4vw, 46px); margin: 12px 0; }
    h1 + p { margin-top: 0; font-size: 17px; }
    .quick { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin: 28px 0; }
    .quick a { padding: 17px; background: #181c1f; border: 1px solid var(--line); border-radius: 12px; font-size: 13px; color: var(--muted); }
    .quick a:hover { border-color: var(--mint); }
    .quick svg { display: block; color: var(--mint); margin-bottom: 14px; }
    .quick strong { display: block; font-size: 16px; }
    article h2 { margin: 44px 0 16px; padding-top: 28px; border-top: 1px solid var(--line); font-size: 28px; }
    article h3 { margin: 32px 0 12px; font-size: 21px; }
    #local-demo + p { border-left: 3px solid var(--mint); background: #152622; padding: 14px 18px; font-size: 14px; border-radius: 0 8px 8px 0; }
    ol, ul { padding-left: 1.4em; }
    li + li { margin-top: .6em; }
    li::marker { color: var(--mint); }
    img { display: block; width: 100%; aspect-ratio: 1440/920; border-radius: 10px; border: 1px solid var(--line); }
    code { font-size: .9em; color: #c5f5e0; }
    pre, .table-wrap { background: #161a1d; border-radius: 10px; border: 1px solid var(--line); overflow: auto; }
    pre { padding: 16px; white-space: pre-wrap; }
    pre button { display: block; margin: 0 0 6px auto; font: 12px system-ui; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { text-align: left; padding: 12px; vertical-align: top; }
    td { border-top: 1px solid var(--line); }
    th { color: white; background: #22282c; }
    td:first-child { min-width: 7em; }
    td code { white-space: nowrap; }
    footer { margin-top: 32px; padding-top: 20px; border-top: 1px solid var(--line); font-size: 14px; }
    footer nav { display: flex; flex-wrap: wrap; gap: 8px 18px; margin-bottom: 10px; }
    dialog { width: min(540px, 92vw); padding: 14px; border-radius: 14px; border: 1px solid #394148; background: #161a1d; color: white; }
    dialog::backdrop { background: #050709bc; }
    dialog input { flex: 1; min-width: 0; background: transparent; border: 0; padding: 8px; }
    #results { overflow: auto; max-height: 55dvh; margin-top: 12px; }
    #results a { display: block; padding: 10px; border-radius: 6px; }
    #results small { display: block; color: #bbc4ca; }
    @media (max-width: 850px) {
        :root { --bar: 58px; }
        html { scroll-padding-top: 116px; }
        .layout { display: block; }
        aside { position: sticky; top: calc(var(--bar) + 1px); z-index: 2; background: #101214; border: 0; border-bottom: 1px solid var(--line); }
        details { padding: 0; max-height: 65dvh; }
        summary { display: list-item; padding: 11px 0; color: var(--mint); font-size: 14px; }
        aside nav { padding-block: 12px; }
        main { padding-block: 26px; }
        #search { width: auto; padding: 8px; }
        #search span, kbd { display: none; }
        .signin { margin-left: 4px; }
        table { display: block; overflow: auto; }
        .table-wrap table { display: table; }
    }
    @media (max-width: 620px) {
        .quick { grid-template-columns: 1fr; gap: 8px; }
        .quick a { display: grid; grid-template-columns: 34px 1fr; padding: 10px 14px; }
        .quick svg { grid-row: span 2; align-self: center; margin: 0; }
        .bar { gap: 7px; }
    }
</style>
