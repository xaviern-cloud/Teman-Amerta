<x-layouts.app title="Pesanan Saya - TemanAmerta">
    <section class="mx-auto max-w-4xl space-y-6">
        <header class="space-y-2">
            <div><span class="anim-box-popup inline-flex items-center rounded-lg border border-amerta-primary/30 bg-amerta-soft px-3 py-1 text-xs font-bold tracking-wide text-amerta-primary">Akun TemanAmerta</span></div>
            <h1 class="anim-text-flow font-display text-3xl font-bold text-amerta-navy">Pesanan saya</h1>
            <p class="text-sm text-amerta-muted">Riwayat dan status pesanan yang dibuat menggunakan akun ini.</p>
        </header>
        @if (auth()->user()->isCustomer())
            <a class="text-sm font-semibold text-amerta-primary hover:underline" href="{{ route('orders.feedback.index') }}">Riwayat feedback layanan</a>
        @endif

        @if (session('success'))<div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif

        <div class="space-y-4" data-stagger-grid>
            @forelse ($orders as $order)
                <article class="interactive-card space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <a href="{{ route('orders.mine.show', $order) }}" class="font-semibold text-amerta-primary hover:underline">{{ $order->kode_pesanan }}</a>
                            <p class="mt-1 text-xs text-amerta-muted">{{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB · {{ $order->item_pesanan_count }} baris barang</p>
                        </div>
                        <span class="rounded-full bg-amerta-surface px-3 py-1.5 text-xs font-semibold text-amerta-navy">{{ $order->status }}</span>
                    </div>

                    <div class="flex flex-wrap items-end justify-between gap-4 border-t border-amerta-border pt-4">
                        <div>
                            <p class="text-xs text-amerta-muted">Pembayaran · {{ $order->pembayaran->first()?->status ?? 'Belum ada' }}</p>
                            <p class="mt-1 font-display text-xl font-bold text-amerta-navy">Rp {{ number_format((float) $order->total_pembayaran, 0, ',', '.') }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('orders.track.form', ['kode_pesanan' => $order->kode_pesanan]) }}" class="motion-expand-btn rounded-lg border border-amerta-border px-3 py-2 text-sm font-semibold text-amerta-navy hover:bg-amerta-surface" aria-label="Lacak pesanan {{ $order->kode_pesanan }}">
                                <svg class="h-4 w-4 shrink-0" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5" stroke-linecap="round"/></svg>
                                <span class="motion-expand-label">Lacak</span>
                            </a>
                            <x-button href="{{ route('orders.mine.show', $order) }}">Lihat detail</x-button>
                            @if (auth()->user()->isCustomer() && $order->status === 'SELESAI' && $order->pembayaran_valid && $order->status_refund === null)
                                <a href="{{ route('orders.mine.show', $order) }}#ulasan" class="self-center text-sm font-semibold text-amerta-primary hover:underline">Kelola ulasan</a>
                                <a href="{{ route('orders.mine.show', $order) }}#feedback-layanan" class="self-center text-sm font-semibold text-amerta-primary hover:underline">Feedback layanan</a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-amerta-border bg-amerta-surface p-8 text-center sm:p-12">
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Belum ada pesanan</h2>
                    <p class="mt-2 text-sm text-amerta-muted">Pesanan yang kamu buat akan tercatat di halaman ini.</p>
                    <x-button href="{{ route('pages.catalog.index') }}" class="mt-5">Jelajahi katalog</x-button>
                </div>
            @endforelse
        </div>

        @if ($orders->hasPages())<div>{{ $orders->links() }}</div>@endif
    </section>
</x-layouts.app>
