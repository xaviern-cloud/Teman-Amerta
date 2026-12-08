@include('pages.order.fulfillment')

@if ($pesanan->status === 'SELESAI')
    <section class="space-y-3 rounded-xl border border-amerta-border bg-amerta-surface p-5">
        <h2 class="font-display text-lg font-bold text-amerta-navy">Realisasi serah terima</h2>
        <dl class="space-y-2 text-sm">
            <div>
                <dt class="text-amerta-muted">Waktu selesai (WIB)</dt>
                <dd class="font-semibold text-amerta-navy">{{ $pesanan->diserahkan_pada ? $pesanan->diserahkan_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'Belum tercatat (data historis)' }}</dd>
            </div>
            <div>
                <dt class="text-amerta-muted">Petugas penyerahan</dt>
                <dd class="font-medium text-amerta-navy">{{ $pesanan->petugasSerahTerima?->nama ?? '—' }}</dd>
            </div>
            @if ($pesanan->lokasi_ambil)
                <div>
                    <dt class="text-amerta-muted">Lokasi pengambilan</dt>
                    <dd>{{ $pesanan->lokasi_ambil }}</dd>
                </div>
            @endif
            @if ($pesanan->mulai_ambil && $pesanan->akhir_ambil)
                <div>
                    <dt class="text-amerta-muted">Jadwal rencana (WIB)</dt>
                    <dd>{{ $pesanan->mulai_ambil->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} – {{ $pesanan->akhir_ambil->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</dd>
                </div>
            @endif
            @if ($pesanan->kontak_ambil)
                <div>
                    <dt class="text-amerta-muted">Kontak pengambilan</dt>
                    <dd>{{ $pesanan->kontak_ambil }}</dd>
                </div>
            @endif
        </dl>
    </section>
@elseif ($pesanan->status === 'DIBATALKAN')
    <p class="text-xs text-amerta-muted">
        Dibatalkan oleh {{ $pesanan->petugasPembatalan?->nama ?? '—' }}
        @if ($pesanan->dibatalkan_pada)
            · {{ $pesanan->dibatalkan_pada->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
        @else
            · Waktu belum tercatat
        @endif
    </p>
@endif

@if (in_array('SIAP DIAMBIL', $nextStatuses))
    <form action="{{ route('admin.pesanan.status', $pesanan) }}" method="POST" class="space-y-3 border-t border-amerta-border pt-4">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="SIAP DIAMBIL">
        <h3 class="font-semibold">Atur pengambilan</h3>
        <label class="block text-sm">Lokasi pengambilan<input class="account-input" name="lokasi_ambil" required maxlength="255" value="{{ old('lokasi_ambil', $pesanan->lokasi_ambil) }}"></label>
        <label class="block text-sm">Mulai (WIB)<input class="account-input" type="datetime-local" name="mulai_ambil" required value="{{ old('mulai_ambil', $pesanan->mulai_ambil?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"></label>
        <label class="block text-sm">Sampai (WIB)<input class="account-input" type="datetime-local" name="akhir_ambil" required value="{{ old('akhir_ambil', $pesanan->akhir_ambil?->timezone('Asia/Jakarta')->format('Y-m-d\TH:i')) }}"></label>
        <label class="block text-sm">Kontak yang bisa dihubungi<input class="account-input" name="kontak_ambil" required maxlength="255" value="{{ old('kontak_ambil', $pesanan->kontak_ambil) }}"></label>
        <x-button type="submit">{{ $pesanan->status === 'SIAP DIAMBIL' ? 'Simpan perubahan jadwal' : 'Tandai siap diambil' }}</x-button>
    </form>
@endif
@if (in_array('SELESAI', $nextStatuses))
    <form action="{{ route('admin.pesanan.status', $pesanan) }}" method="POST">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="SELESAI">
        <x-button type="submit">Konfirmasi barang sudah diambil</x-button>
    </form>
@endif
@if (in_array('DIBATALKAN', $nextStatuses))
    <details class="border-t border-amerta-border pt-4" @if(old('status') === 'DIBATALKAN') open @endif>
        <summary class="cursor-pointer text-sm font-semibold">Batalkan pesanan</summary>
        <form action="{{ route('admin.pesanan.status', $pesanan) }}" method="POST" class="mt-3 space-y-3">
            @csrf @method('PATCH')
            <input type="hidden" name="status" value="DIBATALKAN">
            <label class="block text-sm">Alasan untuk pelanggan<textarea class="account-input" name="alasan_batal" required minlength="5" maxlength="1000">{{ old('alasan_batal') }}</textarea></label>
            @if ($pesanan->pembayaran->contains('status', 'TERVERIFIKASI'))<p class="text-sm">Pembayaran terverifikasi akan dicatat untuk pengembalian dana penuh.</p>@endif
            <x-button type="submit" variant="secondary">Konfirmasi pembatalan</x-button>
        </form>
    </details>
@endif
@if ($pesanan->status_refund === 'PERLU DITINJAU')
    <form action="{{ route('admin.pesanan.refund', $pesanan) }}" method="POST" class="space-y-3 border-t border-amerta-border pt-4">
        @csrf @method('PATCH')
        <input type="hidden" name="tindakan" value="konfirmasi_dana">
        <label class="block text-sm">Nominal dana diterima (Rp)<input class="account-input" type="number" min="0.01" step="0.01" name="nominal_refund" required value="{{ old('nominal_refund', $pesanan->pembayaran->where('status','TERVERIFIKASI')->sum('nominal_pembayaran') ?: '') }}"></label>
        <x-button type="submit">Catat dana untuk dikembalikan</x-button>
    </form>
    @unless ($pesanan->pembayaran->contains('status', 'TERVERIFIKASI'))
        <form action="{{ route('admin.pesanan.refund', $pesanan) }}" method="POST" class="space-y-3">
            @csrf @method('PATCH')
            <input type="hidden" name="tindakan" value="dana_tidak_masuk">
            <label class="block text-sm">Hasil pengecekan untuk pelanggan<input class="account-input" required minlength="3" maxlength="255" name="referensi_refund"></label>
            <x-button type="submit" variant="secondary">Catat dana tidak masuk</x-button>
        </form>
    @endunless
@elseif ($pesanan->status_refund === 'MENUNGGU PENGEMBALIAN')
    <form action="{{ route('admin.pesanan.refund', $pesanan) }}" method="POST" class="space-y-3 border-t border-amerta-border pt-4">
        @csrf @method('PATCH')
        <input type="hidden" name="tindakan" value="sudah_dikembalikan">
        <h3 class="font-semibold">Catat pengembalian yang sudah dilakukan</h3>
        <label class="block text-sm">Referensi pengembalian untuk pelanggan<input class="account-input" name="referensi_refund" required minlength="3" maxlength="255" value="{{ old('referensi_refund') }}"></label>
        <x-button type="submit">Tandai dana sudah dikembalikan</x-button>
    </form>
@endif
