@if ($pesanan->status === 'SIAP DIAMBIL')
    <section class="space-y-3 rounded-xl border border-amerta-border bg-amerta-surface p-5">
        <h2 class="font-display text-lg font-bold">Pengambilan pesanan</h2>
        @if ($pesanan->mulai_ambil && $pesanan->akhir_ambil)
            <dl class="space-y-2 text-sm">
                <div><dt class="text-amerta-muted">Lokasi</dt><dd class="font-semibold">{{ $pesanan->lokasi_ambil }}</dd></div>
                <div><dt class="text-amerta-muted">Jadwal (WIB)</dt><dd>{{ $pesanan->mulai_ambil->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} – {{ $pesanan->akhir_ambil->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd></div>
                <div><dt class="text-amerta-muted">Kontak panitia</dt><dd>{{ $pesanan->kontak_ambil }}</dd></div>
            </dl>
            <p class="text-sm">{{ $pesanan->akhir_ambil->isPast() ? 'Jadwal ini sudah lewat. Hubungi kontak di atas untuk mengatur pengambilan.' : 'Tunjukkan kode pesananmu saat mengambil barang.' }}</p>
        @else
            <p class="text-sm">Jadwal dan lokasi belum tercatat. Hubungi panitia dengan kode pesanan sebelum berangkat.</p>
        @endif
    </section>
@elseif ($pesanan->status === 'DIBATALKAN')
    <section class="space-y-3 rounded-xl border border-amerta-border bg-amerta-surface p-5">
        <h2 class="font-display text-lg font-bold">Pembatalan pesanan</h2>
        <p class="text-sm"><strong>Alasan</strong> · {{ $pesanan->alasan_batal ?: 'Alasan pembatalan sebelumnya belum tercatat.' }}</p>
        @if ($pesanan->status_refund)
            <h3 class="text-sm font-bold">Pengembalian dana</h3>
            <p class="text-sm">{{ match ($pesanan->status_refund) {
                'PERLU DITINJAU' => 'Panitia sedang mencocokkan pembayaran dan riwayat pengembalian dana.',
                'MENUNGGU PENGEMBALIAN' => 'Dana perlu dikembalikan oleh panitia. Pantau pembaruannya di sini.',
                'DANA TIDAK MASUK' => 'Panitia mencatat dana tidak diterima. Jika kamu sudah membayar, hubungi panitia dengan bukti transfer.',
                'SUDAH DIKEMBALIKAN' => 'Panitia sudah mencatat pengembalian dana. Periksa mutasi rekeningmu.',
                default => $pesanan->status_refund,
            } }}</p>
            @if ($pesanan->nominal_refund)<p class="text-sm font-semibold">Rp {{ number_format($pesanan->nominal_refund, 0, ',', '.') }}</p>@endif
            @if ($pesanan->referensi_refund)<p class="break-words text-sm">Catatan panitia · {{ $pesanan->referensi_refund }}</p>@endif
            @if ($pesanan->refund_dicatat_pada)<p class="text-xs text-amerta-muted">Dicatat {{ $pesanan->refund_dicatat_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</p>@endif
        @else
            <p class="text-sm">Jika sudah transfer, hubungi panitia dengan kode pesanan dan bukti pembayaran.</p>
        @endif
    </section>
@endif
