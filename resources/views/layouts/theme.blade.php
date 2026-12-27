{{-- Colours for the whole system: wine and violet, with amber for highlights. --}}
<style>
    :root { --wine: #7a1f4d; --violet: #5b21b6; --amber: #f5a524; --teal: #0f9f8f; --coral: #ef5b4c; --ink: #2a1030; }

    body { background: linear-gradient(160deg, #fbf5fa 0%, #f3f0ff 55%, #fff6e6 100%) fixed; }

    /* Top bar */
    nav.app-bar { background: linear-gradient(90deg, #7a1f4d, #5b21b6 60%, #3b2a9e); border: 0; }
    nav.app-bar .app-bar-btn, nav.app-bar .app-brand { color: #fff; }
    nav.app-bar .app-bar-btn:hover { background: rgba(255, 255, 255, .15); }
    .brand-mark { background: var(--amber); }
    .brand-mark i { color: var(--ink); }

    /* Side menu */
    #sidebar { padding-top: 5.25rem; }
    #sidebar, #sidebar > div { background: linear-gradient(180deg, #3a1238 0%, #2c1450 100%); border: 0; }
    #sidebar a, #sidebar button { color: #f1e6f6; }
    #sidebar a:hover, #sidebar button:hover { background: rgba(255, 255, 255, .1); color: #fff; }
    #sidebar a.bg-gray-100 { background: var(--amber); color: var(--ink); font-weight: 600; }
    #sidebar a.bg-gray-100 i { color: var(--ink) !important; }
    #sidebar .bg-blue-600 { background: var(--wine); }
    #sidebar .border-t { border-color: rgba(255, 255, 255, .18); }
    #sidebar li i { color: #d9bfe6; }
    #sidebar .fa-tachometer-alt { color: #ffc861; } #sidebar .fa-wine-bottle { color: #ff8fab; }
    #sidebar .fa-tags { color: #7ee0b8; }           #sidebar .fa-truck { color: #8ecbff; }
    #sidebar .fa-boxes { color: #ffb27a; }          #sidebar .fa-shopping-cart { color: #a5f0e4; }
    #sidebar .fa-users { color: #f7a8e0; }          #sidebar .fa-users-cog { color: #c3b5ff; }
    #sidebar .fa-chart-line { color: #9be887; }     #sidebar .fa-chart-bar { color: #ffd166; }

    /* Cards */
    main .bg-white.rounded-xl { border-color: #eadff2; box-shadow: 0 6px 18px rgba(91, 33, 182, .08); }
    main .grid > .bg-white.rounded-xl { border-top: 4px solid var(--violet); }
    main .grid > .bg-white.rounded-xl:nth-child(4n + 2) { border-top-color: var(--teal); }
    main .grid > .bg-white.rounded-xl:nth-child(4n + 3) { border-top-color: var(--amber); }
    main .grid > .bg-white.rounded-xl:nth-child(4n) { border-top-color: var(--coral); }
    main thead, main thead tr { background: #f3eafa; }
    main thead th { color: #4c1d6b; }

    /* Dashboard */
    .hero { background: linear-gradient(100deg, #7a1f4d, #b0306a 45%, #f08a3c); color: #fff; }
    .hero h1, .hero p, .hero span, .hero button { color: #fff; }
    main .grid > .kpi { border: 0; color: #fff; }
    .kpi p, .kpi h3, .kpi a, .kpi i, .kpi span { color: #fff !important; }
    .kpi .kpi-icon { background: rgba(255, 255, 255, .2); }
    .kpi .border-t { border-color: rgba(255, 255, 255, .25); }
    main .bg-white.kpi-violet { background: linear-gradient(135deg, #6d28d9, #4c1d95); }
    main .bg-white.kpi-teal { background: linear-gradient(135deg, #0b8074, #075e56); }
    main .bg-white.kpi-wine { background: linear-gradient(135deg, #b0306a, #7a1f4d); }
    main .bg-white.kpi-coral { background: linear-gradient(135deg, #c2410c, #9a2f0a); }

    /* Till */
    .product-card { background: #fff; border: 1px solid #eadff2; border-left: 6px solid var(--tone, #5b21b6); }
    .product-icon { background: var(--tone, #5b21b6); color: #fff; }
    .product-card .text-blue-600 { color: var(--tone, #5b21b6); }
    .product-card .add-to-cart-btn { background: var(--tone, #5b21b6); }
    .product-card .add-to-cart-btn:hover { filter: brightness(.88); }
    .mpesa-panel { background: #e6f6ea; color: #10401f; border: 1px solid #8fce9f; }
    #cart-total { color: var(--wine); font-size: 1.35rem; }

    @media (prefers-color-scheme: dark) {
        body { background: #170d22; }
        main .bg-white.rounded-xl { border-color: #40305a; }
        main thead, main thead tr { background: #33244a; }
        main thead th { color: #e7d8f5; }
        .product-card { background: #221533; border-color: #40305a; }
        .product-card .text-blue-600, #cart-total { color: #ffc861; }
    }
</style>
