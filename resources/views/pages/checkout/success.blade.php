<x-layouts.app title="Pesanan Berhasil - TemanAmerta">
    <section class="mx-auto max-w-xl space-y-5 rounded-xl border border-amerta-border bg-white p-6 text-center shadow-neo-sm sm:p-9">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-3xl font-bold text-amerta-primary" aria-hidden="true">✓</div>
        <div>
            <h1 class="font-display text-2xl font-bold text-amerta-navy">Pesanan berhasil dibuat</h1>
            <p class="mt-2 text-sm leading-relaxed text-amerta-muted">Terima kasih, {{ auth()->user()->nama }}. Bukti pembayaran sudah tercatat dan menunggu verifikasi admin.</p>
        </div>

        <dl class="space-y-3 rounded-lg bg-amerta-surface p-4 text-left text-sm">
            <div class="flex items-start justify-between gap-4"><dt class="text-amerta-muted">Kode pesanan</dt><dd class="font-bold tracking-wide text-amerta-primary">{{ $order->kode_pesanan }}</dd></div>
            <div class="flex items-start justify-between gap-4"><dt class="text-amerta-muted">Tanggal</dt><dd class="font-medium text-amerta-navy">{{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }}</dd></div>
            <div class="flex items-start justify-between gap-4"><dt class="text-amerta-muted">Total</dt><dd class="font-semibold text-amerta-navy">Rp {{ number_format((float) $order->total_pembayaran, 0, ',', '.') }}</dd></div>
            <div class="flex items-start justify-between gap-4"><dt class="text-amerta-muted">Status</dt><dd class="font-semibold text-amerta-navy">{{ $order->status }}</dd></div>
        </dl>

        <p class="text-xs leading-relaxed text-amerta-muted">Simpan kode pesanan ini untuk melacak status atau menghubungi panitia.</p>
        <div class="flex flex-col justify-center gap-3 sm:flex-row">
            <x-button href="{{ route('orders.mine.show', $order) }}" variant="secondary">Lihat pesanan</x-button>
            <x-button href="{{ route('orders.track.form') }}" variant="secondary">Lacak pesanan</x-button>
            <x-button href="{{ route('home') }}">Kembali ke beranda</x-button>
        </div>
    </section>
</x-layouts.app>
