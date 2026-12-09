@php
    $product = request()->route('produk');
    $authParams = $product ? ['produk' => $product] + \App\Support\CatalogNavigation::detailParams(request()) : [];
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

        <nav class="shop-header-nav max-md:hidden" data-liquid-nav aria-label="Navigasi utama">
            <span class="shop-nav-liquid-pill" data-nav-liquid-pill aria-hidden="true">
                <span class="shop-nav-liquid-ripple" data-nav-liquid-ripple></span>
            </span>
            @foreach ($links as [$label, $route, $patterns])
                <a class="shop-header-tab whitespace-nowrap" href="{{ route($route) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <x-global-search />

        <div class="shop-header-actions">
            <button type="button" data-theme-toggle class="shop-header-icon" aria-label="Aktifkan mode gelap" aria-pressed="false" title="Ubah mode gelap / terang">
                <span class="shop-theme-symbol">
                    <span class="motion-icon-morph">
                        <svg class="morph-state-a h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        <svg class="morph-state-b h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                    </span>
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

{{-- Consistent Mobile Floating Bottom Navbar & Hold-for-Shortcut (< 768px only) --}}
<div class="mobile-shortcut-backdrop md:hidden" data-mobile-shortcut-backdrop aria-hidden="true"></div>

<div class="mobile-shortcut-dock md:hidden" data-mobile-shortcut-dock aria-hidden="true" role="menu" aria-label="Shortcut cepat mobile">
    <a href="{{ route('cart.index') }}" class="mobile-shortcut-item" data-shortcut-item role="menuitem" aria-label="Keranjang belanja">
        <span class="relative inline-flex">
            <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4h3l2.2 11h10.9l2.5-8H6"/><circle cx="9" cy="20" r="1"/><circle cx="17" cy="20" r="1"/></svg>
            @if ($cartCount > 0)
                <span class="absolute -right-2 -top-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-amerta-primary px-1 text-[10px] font-bold text-white">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
            @endif
        </span>
        <span>Keranjang</span>
    </a>
    <button type="button" class="mobile-shortcut-item" data-shortcut-item data-shortcut-action="search" role="menuitem" aria-label="Cari produk">
        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 4.5 4.5" stroke-linecap="round"/></svg>
        <span>Cari</span>
    </button>
    <a href="{{ route('panduan_buku_fakultas') }}" class="mobile-shortcut-item" data-shortcut-item role="menuitem" aria-label="Panduan fakultas">
        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
        <span>Panduan</span>
    </a>
    <a href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('orders.mine')) : route('login', $authParams) }}" class="mobile-shortcut-item" data-shortcut-item role="menuitem" aria-label="{{ auth()->check() ? 'Akun dan pesanan saya' : 'Masuk akun' }}">
        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg>
        <span>{{ auth()->check() ? 'Akun' : 'Masuk' }}</span>
    </a>
    <button type="button" class="mobile-shortcut-item" data-shortcut-item data-shortcut-action="theme" role="menuitem" aria-label="Ubah tema gelap atau terang">
        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        <span>Tema</span>
    </button>
</div>

<nav class="mobile-bottom-dock md:hidden" data-mobile-dock aria-label="Navigasi cepat mobile">
    <span class="mobile-dock-pill" data-mobile-dock-pill aria-hidden="true"></span>
    <a href="{{ route('home') }}" class="mobile-dock-item" @if(request()->routeIs('home')) aria-current="page" @endif aria-label="Beranda">
        <svg class="h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Beranda</span>
    </a>
    <a href="{{ route('pages.catalog.index') }}" class="mobile-dock-item" @if(request()->routeIs('pages.catalog.*')) aria-current="page" @endif aria-label="Katalog">
        <svg class="h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        <span>Katalog</span>
    </a>
    <a href="{{ route('custom-requests.index') }}" class="mobile-dock-item" @if(request()->routeIs('custom-requests.*')) aria-current="page" @endif aria-label="Custom dan FAQ">
        <svg class="h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <span>Custom</span>
    </a>
    <a href="{{ route('orders.track.form') }}" class="mobile-dock-item" @if(request()->routeIs('orders.track*', 'home.pesanan')) aria-current="page" @endif aria-label="Lacak pesanan">
        <svg class="h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
        <span>Lacak</span>
    </a>
    <button type="button" class="mobile-dock-hold-btn" data-hold-trigger aria-label="Tahan untuk shortcut cepat" aria-expanded="false" aria-haspopup="menu" title="Tahan untuk shortcut cepat">
        <svg class="mobile-hold-ring" viewBox="0 0 48 48" aria-hidden="true">
            <circle cx="24" cy="24" r="22"></circle>
        </svg>
        <svg class="h-5 w-5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        @if ($cartCount > 0)
            <span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full border border-[#153373] bg-[#ffe259] px-1 text-[10px] font-extrabold text-[#153373]">{{ $cartCount > 99 ? '99+' : $cartCount }}</span>
        @endif
    </button>
</nav>
