<x-layouts.app title="Dashboard - TemanAmerta">
    <section class="mx-auto max-w-3xl space-y-6 rounded-xl border border-amerta-border bg-white p-6 sm:p-8">
        <div>
            <p class="text-sm font-medium text-amerta-muted">Akun TemanAmerta</p>
            <h1 class="mt-1 font-display text-2xl font-bold text-amerta-navy">Selamat datang, {{ auth()->user()?->nama }}</h1>
            <p class="mt-2 text-sm text-amerta-secondary-text">Silakan jelajahi katalog atau pantau riwayat pesanan Anda.</p>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-button href="{{ route('pages.catalog.index') }}">Lihat katalog</x-button>
            <x-button href="{{ route('orders.mine') }}" variant="secondary">Pesanan saya</x-button>
            @if (auth()->user()?->isAdmin())
                <x-button href="{{ route('admin.dashboard') }}" variant="secondary">Panel admin</x-button>
            @endif
        </div>
    </section>
</x-layouts.app>
