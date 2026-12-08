<x-layouts.app title="Dashboard - TemanAmerta">
    <section class="mx-auto max-w-4xl space-y-8">
        <a href="{{ route('orders.feedback.index') }}" class="inline-block text-sm font-semibold text-amerta-primary hover:underline">Feedback layanan saya</a>

        {{-- Header --}}
        <header class="space-y-1">
            <p class="text-sm font-semibold text-amerta-primary">TemanAmerta</p>
            <h1 class="font-display text-3xl font-bold text-amerta-navy">
                Halo, {{ auth()->user()->nama }}!
            </h1>
            <p class="text-sm text-amerta-muted">Selamat datang kembali di TemanAmerta.</p>
        </header>

        {{-- Flash messages --}}
        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        {{-- Pintasan / Shortcut cards --}}
        <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <a href="{{ route('pages.catalog.index') }}"
               class="flex flex-col items-center gap-2 rounded-xl border border-amerta-border bg-white p-5 text-center shadow-neo-sm transition hover:bg-amerta-surface">
                <span class="text-2xl" aria-hidden="true">🛍️</span>
                <span class="text-sm font-semibold text-amerta-navy">Katalog</span>
            </a>

            <a href="{{ route('orders.mine') }}"
               class="flex flex-col items-center gap-2 rounded-xl border border-amerta-border bg-white p-5 text-center shadow-neo-sm transition hover:bg-amerta-surface">
                <span class="text-2xl" aria-hidden="true">📦</span>
                <span class="text-sm font-semibold text-amerta-navy">Pesanan saya</span>
            </a>

            <a href="{{ route('orders.track.form') }}"
               class="flex flex-col items-center gap-2 rounded-xl border border-amerta-border bg-white p-5 text-center shadow-neo-sm transition hover:bg-amerta-surface">
                <span class="text-2xl" aria-hidden="true">🔍</span>
                <span class="text-sm font-semibold text-amerta-navy">Lacak pesanan</span>
            </a>

            <a href="{{ route('profile.edit') }}"
               class="flex flex-col items-center gap-2 rounded-xl border border-amerta-border bg-white p-5 text-center shadow-neo-sm transition hover:bg-amerta-surface">
                <span class="text-2xl" aria-hidden="true">👤</span>
                <span class="text-sm font-semibold text-amerta-navy">Profil saya</span>
            </a>
        </div>

        {{-- Pesanan terbaru --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-xl font-bold text-amerta-navy">Pesanan terbaru</h2>
                <a href="{{ route('orders.mine') }}"
                   class="text-sm font-semibold text-amerta-primary hover:underline">
                    Lihat semua →
                </a>
            </div>

            @forelse ($recentOrders as $order)
                <article class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <a href="{{ route('orders.mine.show', $order) }}"
                               class="font-semibold text-amerta-primary hover:underline">
                                {{ $order->kode_pesanan }}
                            </a>
                            <p class="mt-1 text-xs text-amerta-muted">
                                {{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}
                                · {{ $order->item_pesanan_count }} baris barang
                            </p>
                        </div>
                        <span class="rounded-full bg-amerta-surface px-3 py-1.5 text-xs font-semibold text-amerta-navy">
                            {{ $order->status }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-end justify-between gap-4 border-t border-amerta-border pt-4">
                        <div>
                            <p class="text-xs text-amerta-muted">
                                Pembayaran · {{ $order->pembayaran->first()?->status ?? 'Belum ada' }}
                            </p>
                            <p class="mt-1 font-display text-xl font-bold text-amerta-navy">
                                Rp {{ number_format((float) $order->total_pembayaran, 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('orders.track.form', ['kode_pesanan' => $order->kode_pesanan]) }}"
                               class="rounded-lg border border-amerta-border px-3 py-2 text-sm font-semibold text-amerta-navy hover:bg-amerta-surface">
                                Lacak
                            </a>
                            <x-button href="{{ route('orders.mine.show', $order) }}">Lihat detail</x-button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-amerta-border bg-amerta-surface p-8 text-center sm:p-12">
                    <p class="text-4xl" aria-hidden="true">📭</p>
                    <h3 class="mt-4 font-display text-xl font-bold text-amerta-navy">Belum ada pesanan</h3>
                    <p class="mt-2 text-sm text-amerta-muted">
                        Pesanan yang kamu buat akan tercatat di sini.
                    </p>
                    <x-button href="{{ route('pages.catalog.index') }}" class="mt-5">
                        Jelajahi katalog
                    </x-button>
                </div>
            @endforelse
        </div>

    </section>
    <x-ordering-steps />
</x-layouts.app>
