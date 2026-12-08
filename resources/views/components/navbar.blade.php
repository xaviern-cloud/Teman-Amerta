@php
    $product = request()->route('produk');
    $authParams = $product ? ['produk' => $product] + \App\Support\CatalogNavigation::detailParams(request()) : [];
    $searchTerm = request()->routeIs('pages.catalog.index') ? request()->query('q') : '';
    $cartCount = auth()->check()
        ? (int) \App\Models\ItemKeranjang::whereHas('keranjang', fn ($q) => $q->where('id_pengguna', auth()->id()))->sum('jumlah')
        : 0;
    $links = [
        ['Beranda', 'home', ['home']],
        ['Katalog', 'pages.catalog.index', ['pages.catalog.*']],
        ['Custom & FAQ', 'custom-requests.index', ['custom-requests.*']],
        ['Lacak Pesanan', 'orders.track.form', ['orders.track*', 'home.pesanan']],
        ['Panduan', 'panduan_buku_fakultas', ['panduan_buku_fakultas', 'guidebooks.show']],
    ];
@endphp
<header class="shop-header">
    <div class="shop-header-inner">
        <a href="{{ route('home') }}" class="shop-wordmark" aria-label="Beranda TemanAmerta">TemanAmerta</a>

        <nav class="shop-header-nav" data-liquid-nav aria-label="Navigasi utama">
            <span class="shop-nav-liquid-pill" data-nav-liquid-pill aria-hidden="true">
                <span class="shop-nav-liquid-ripple" data-nav-liquid-ripple></span>
            </span>
            @foreach ($links as [$label, $route, $patterns])
                <a class="shop-header-tab whitespace-nowrap" href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <form id="catalog-search" class="shop-header-search" method="GET" action="{{ route('pages.catalog.index') }}" role="search" aria-label="Cari produk di katalog">
            <input type="search" name="q" maxlength="100" aria-label="Cari atribut ospek" placeholder="Cari atribut ospek..." value="{{ is_string($searchTerm) ? mb_substr($searchTerm, 0, 100) : '' }}">
            <button type="submit" aria-label="Cari produk">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="6.5"/><path d="m15 15 5 5" stroke-linecap="round"/></svg>
            </button>
        </form>

        <div class="shop-header-actions">
            <button type="button" data-theme-toggle class="shop-header-icon" aria-label="Aktifkan mode gelap" aria-pressed="false" title="Ubah mode gelap / terang">
                <span class="shop-theme-symbol">
                    <svg class="theme-icon-moon h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg class="theme-icon-sun h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                </span>
            </button>
            <a href="{{ route('cart.index') }}" class="shop-header-icon relative" aria-label="Keranjang belanja" title="Keranjang belanja" @if(request()->routeIs('cart.index')) aria-current="page" @endif>
                <span class="shop-cart-symbol">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h3l2.2 11h10.9l2.5-8H6"/><circle cx="9" cy="20" r="1"/><circle cx="17" cy="20" r="1"/></svg>
                </span>
                @if ($cartCount > 0)
                    <span class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-amerta-primary px-1 text-[11px] font-bold leading-none text-white">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
                @endif
            </a>
            <details class="shop-header-account" x-on:click.outside="$el.open = false" x-on:keydown.escape="if ($el.open) { $el.open = false; $refs.accountButton.focus() }" x-data>
                <summary class="shop-header-icon" aria-label="Menu akun" title="Menu akun" x-ref="accountButton">
                    <span class="shop-account-symbol">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2Z"/></svg>
                    </span>
                </summary>
                <div class="shop-account-links">
                    @auth
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}">Dashboard admin</a>
                        @else
                            <a href="{{ route('dashboard') }}">Dashboard</a>
                            <a href="{{ route('orders.mine') }}">Pesanan saya</a>
                        @endif
                        <a href="{{ route('profile.edit') }}">Profil saya</a>
                        <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit">Keluar</button></form>
                    @else
                        <a href="{{ route('login', $authParams) }}">Masuk</a>
                        <a href="{{ route('register', $authParams) }}">Daftar</a>
                    @endauth
                </div>
            </details>
        </div>
    </div>
</header>
