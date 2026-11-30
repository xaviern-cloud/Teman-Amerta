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
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-amerta-bg font-sans text-amerta-navy antialiased md:flex">
    <aside class="border-b border-amerta-border bg-white md:sticky md:top-0 md:h-screen md:w-64 md:shrink-0 md:border-b-0 md:border-r">
        <div class="flex h-16 items-center gap-3 border-b border-amerta-border px-5">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-amerta-primary text-sm font-bold text-white">TA</span>
            <div>
                <p class="font-display text-sm font-bold text-amerta-navy">TemanAmerta</p>
                <p class="text-xs text-amerta-muted">Panel admin</p>
            </div>
        </div>

        <nav class="flex gap-2 overflow-x-auto p-3 md:block md:space-y-1" aria-label="Menu admin">
            <a href="{{ route('admin.dashboard') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.dashboard'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.dashboard'),
            ])>Dashboard</a>
            <a href="{{ route('admin.produk.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.produk.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.produk.*'),
            ])>Produk</a>
            <a href="{{ route('admin.kategori.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.kategori.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.kategori.*'),
            ])>Kategori</a>
            <a href="{{ route('admin.batch.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.batch.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.batch.*'),
            ])>Batch pre-order</a>
            <a href="{{ route('admin.template-kustom.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.template-kustom.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.template-kustom.*'),
            ])>Template kustom</a>
            <a href="{{ route('admin.pesanan.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.pesanan.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.pesanan.*'),
            ])>Pesanan</a>
            <a href="{{ route('admin.pembayaran.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.pembayaran.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.pembayaran.*'),
            ])>Verifikasi pembayaran</a>
            <a href="{{ route('admin.pengguna.index') }}" @class([
                'block shrink-0 rounded-lg px-3 py-2.5 text-sm font-medium transition',
                'bg-amerta-surface text-amerta-navy' => request()->routeIs('admin.pengguna.*'),
                'text-amerta-secondary-text hover:bg-amerta-surface' => !request()->routeIs('admin.pengguna.*'),
            ])>Pengguna</a>
        </nav>

        <div class="hidden border-t border-amerta-border p-4 md:absolute md:bottom-0 md:left-0 md:block md:w-64">
            <p class="truncate text-sm font-semibold text-amerta-navy">{{ auth()->user()?->nama ?? 'Admin' }}</p>
            <p class="truncate text-xs text-amerta-muted">{{ auth()->user()?->email }}</p>
            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button class="text-sm font-medium text-amerta-muted hover:text-amerta-navy">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="min-w-0 flex-1">
        <header class="flex min-h-16 items-center justify-between border-b border-amerta-border bg-white px-4 sm:px-6 lg:px-8">
            <h1 class="font-display text-lg font-bold text-amerta-navy">{{ $header ?? 'Admin' }}</h1>
            <form method="POST" action="{{ route('logout') }}" class="md:hidden">@csrf<button class="nav-quiet">Keluar</button></form>
            <span class="hidden rounded-full bg-amerta-surface px-3 py-1 text-xs font-medium text-amerta-muted sm:inline-flex">TemanAmerta</span>
        </header>
        <div class="mx-auto w-full max-w-7xl p-4 sm:p-6 lg:p-8">
            {{ $slot }}
        </div>
        <div class="px-4 pb-4 md:hidden">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-sm font-medium text-amerta-muted hover:text-amerta-navy">Keluar</button>
            </form>
        </div>
    </main>
</body>
</html>
