<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Admin - TemanAmerta' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Syne:wght@600;700;800&display=swap" rel="stylesheet">
    <script>
        (() => {
            try {
                const saved = localStorage.getItem('amerta-theme');
                const dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', dark);
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            } catch (_) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="storefront min-h-screen bg-amerta-bg font-sans text-amerta-navy antialiased md:flex">
    <div id="amerta-top-progress" aria-hidden="true"></div>
    <aside class="admin-sidebar border-b-[6px] border-[#ffe259] bg-[#153373] text-white md:sticky md:top-0 md:flex md:h-screen md:w-64 md:shrink-0 md:flex-col md:border-b-0 md:border-r-[6px]">
        <div class="flex h-16 items-center gap-3 border-b border-white/15 px-5">
            <div>
                <p class="font-display text-sm font-bold tracking-tight text-white">TemanAmerta</p>
                <p class="text-xs text-[#ffe259]">Panel admin</p>
            </div>
        </div>

        <nav class="flex gap-2 overflow-x-auto p-3 md:flex-1 md:block md:space-y-1.5 md:overflow-y-auto" aria-label="Menu admin">
            @php
                $adminNav = [
                    ['Dashboard', 'admin.dashboard', 'admin.dashboard', 'dashboard'],
                    ['Produk', 'admin.produk.index', 'admin.produk.*', 'produk'],
                    ['Kategori', 'admin.kategori.index', 'admin.kategori.*', 'kategori'],
                    ['Batch pre-order', 'admin.batch.index', 'admin.batch.*', 'batch'],
                    ['Template kustom', 'admin.template-kustom.index', 'admin.template-kustom.*', 'template'],
                    ['Impor data', 'admin.import.index', 'admin.import.*', 'template'],
                    ['Pengajuan custom', 'admin.pengajuan-custom.index', 'admin.pengajuan-custom.*', 'template'],
                    ['Pesanan', 'admin.pesanan.index', 'admin.pesanan.*', 'pesanan'],
                    ['Pengalaman pelanggan', 'admin.pengalaman.overview', 'admin.pengalaman.*', 'pengguna'],
                    ['Verifikasi pembayaran', 'admin.pembayaran.index', 'admin.pembayaran.*', 'pembayaran'],
                    ['Pengguna', 'admin.pengguna.index', 'admin.pengguna.*', 'pengguna'],
                ];
            @endphp
            @foreach ($adminNav as [$label, $route, $pattern, $icon])
                <a href="{{ route($route) }}"
                   class="admin-nav-link flex items-center gap-3 shrink-0 whitespace-nowrap rounded-xl px-3.5 py-2.5 text-sm font-bold"
                   @if(request()->routeIs($pattern)) aria-current="page" @endif>
                    <x-admin-icon :name="$icon" />
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        <div class="hidden border-t border-white/15 bg-[#0f2658]/60 p-4 md:block">
            <p class="truncate text-sm font-bold text-white">{{ auth()->user()?->nama ?? 'Admin' }}</p>
            <p class="truncate text-xs text-white/75">{{ auth()->user()?->email }}</p>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 py-1.5 text-xs font-bold text-white hover:bg-[#ffe259] hover:text-[#153373]">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="amerta-page-main min-w-0 flex-1">
        <header class="flex min-h-16 items-center justify-between gap-3 border-b-2 border-[#153373] bg-white px-4 sm:px-6 lg:px-8">
            <h1 class="font-display text-lg font-bold text-[#153373]">{{ $header ?? 'Admin' }}</h1>
            <div class="flex items-center gap-3">
                <button type="button" data-theme-toggle class="inline-flex h-9 w-9 items-center justify-center rounded-lg border-2 border-[#153373] bg-amerta-surface text-[#153373] transition hover:-translate-y-0.5 hover:bg-[#ffe259] dark:border-[#354c78] dark:text-[#ffe259]" aria-label="Aktifkan mode gelap" aria-pressed="false" title="Ubah mode gelap / terang">
                    <svg class="theme-icon-moon h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg class="theme-icon-sun h-4 w-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
                </button>
                <a href="{{ route('home') }}" class="hidden rounded-lg border-2 border-[#153373] bg-amerta-surface px-3 py-1.5 text-xs font-bold text-[#153373] transition hover:-translate-y-0.5 hover:bg-[#ffe259] sm:inline-flex">Lihat toko &rarr;</a>
                <form method="POST" action="{{ route('logout') }}" class="md:hidden">@csrf<button type="submit" class="rounded-lg border-2 border-[#153373] px-3 py-1.5 text-xs font-bold text-[#153373]">Keluar</button></form>
            </div>
        </header>
        <div class="relative mx-auto w-full max-w-7xl p-4 sm:p-6 lg:p-8">
            <x-skeletons.page-shell />
            {{ $slot }}
        </div>
    </main>
</body>
</html>
