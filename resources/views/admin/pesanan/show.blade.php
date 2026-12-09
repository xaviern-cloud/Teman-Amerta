<x-admin-layout>
    <x-slot name="title">{{ $pesanan->kode_pesanan }} - Admin TemanAmerta</x-slot>
    <x-slot name="header">Rincian pesanan</x-slot>

    <div class="mx-auto max-w-5xl space-y-5">
        @if (session('success'))<div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif

        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('admin.pesanan.index') }}" class="text-sm font-semibold text-amerta-muted hover:text-amerta-primary">← Kembali ke pesanan</a>
                <h1 class="mt-2 font-display text-2xl font-bold text-amerta-navy">{{ $pesanan->kode_pesanan }}</h1>
                <p class="mt-1 text-sm text-amerta-muted">{{ \Illuminate\Support\Carbon::parse($pesanan->tanggal_pesanan)->format('d M Y, H:i') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.pesanan.zip', $pesanan) }}" class="rounded-lg border border-amerta-border bg-white px-3 py-1.5 text-xs font-bold text-amerta-navy hover:bg-amerta-surface">Unduh ZIP Produksi</a>
                <span class="rounded-full bg-amerta-surface px-3 py-1.5 text-sm font-semibold text-amerta-navy">{{ $pesanan->status }}</span>
            </div>
        </div>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <div class="space-y-5">
                <section class="space-y-3 rounded-xl border border-amerta-border bg-white p-5">
                    <h2 class="font-semibold text-amerta-navy">Barang yang dipesan</h2>
                    @foreach ($pesanan->itemPesanan as $item)
                        <article class="space-y-3 border-t border-amerta-border pt-3 first:border-0 first:pt-0">
                            <div class="flex flex-wrap justify-between gap-3">
                                <div><h3 class="font-medium text-amerta-navy">{{ $item->nama_produk_transaksi }}{{ $item->nama_varian_transaksi ? ' · ' . $item->nama_varian_transaksi : '' }}</h3><p class="mt-1 text-xs text-amerta-muted">{{ $item->batchProduk?->batch?->nama ?? 'Batch tidak tersedia' }} · {{ $item->jumlah }} unit × Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</p></div>
                                <strong class="text-sm text-amerta-navy">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                            </div>

                            @if ($item->nilaiKustomPesanan->isNotEmpty())
                                <div class="space-y-3 rounded-lg bg-amerta-surface p-3">
                                    <h4 class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Data kustom</h4>
                                    @foreach ($item->nilaiKustomPesanan->groupBy('nomor_unit') as $unit => $values)
                                        <div class="space-y-1 text-sm">
                                            <p class="font-semibold text-amerta-navy">Unit {{ $unit }}</p>
                                            @foreach ($values as $value)
                                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                                    <span class="text-amerta-muted">{{ $value->nama_kolom_transaksi }}</span>
                                                    @if ($value->referensi_berkas)
                                                        @if (app(\App\Services\Media\PrivateFileService::class)->exists($value->referensi_berkas))
                                                            <span class="flex items-center gap-2">
                                                                <a href="{{ route('admin.pesanan.dokumen-kustom', ['nilai' => $value, 'inline' => 1]) }}" target="_blank" rel="noopener" class="font-semibold text-amerta-navy hover:underline">Pratinjau</a>
                                                                <span class="text-amerta-muted">·</span>
                                                                <a href="{{ route('admin.pesanan.dokumen-kustom', $value) }}" class="font-semibold text-amerta-primary hover:underline">Unduh asli</a>
                                                            </span>
                                                        @else
                                                            <span class="rounded bg-red-50 px-2 py-0.5 text-xs font-semibold text-red-700">File hilang di storage</span>
                                                        @endif
                                                    @else
                                                        <span class="font-medium text-amerta-navy">{{ $value->nilai_teks }}</span>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @endforeach
                    <div class="flex justify-between border-t border-amerta-border pt-4 text-sm"><span class="font-semibold text-amerta-navy">Total</span><strong class="text-lg text-amerta-navy">Rp {{ number_format((float) $pesanan->total_pembayaran, 0, ',', '.') }}</strong></div>
                </section>

                <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5">
                    <h2 class="font-semibold text-amerta-navy">Riwayat pembayaran</h2>
                    @forelse ($pesanan->pembayaran as $payment)
                        <article class="space-y-3 rounded-lg border border-amerta-border p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div><p class="font-semibold text-amerta-navy">{{ $payment->status }} · {{ $payment->jenis_pembayaran }}</p><p class="mt-1 text-xs text-amerta-muted">{{ $payment->diunggah_pada ? \Illuminate\Support\Carbon::parse($payment->diunggah_pada)->format('d M Y, H:i') : 'Tanggal unggah tidak tersedia' }} · Rp {{ number_format((float) $payment->nominal_pembayaran, 0, ',', '.') }} · Diunggah oleh {{ $payment->pengunggah?->nama ?? '—' }}</p></div>
                                <a href="{{ route('admin.pembayaran.bukti', $payment) }}" class="text-sm font-semibold text-amerta-primary hover:underline">Unduh bukti</a>
                            </div>
                            {{-- B06: Ringkasan keputusan pemeriksa --}}
                            @if (in_array($payment->status, ['TERVERIFIKASI', 'DITOLAK']))
                                <div class="rounded-md bg-amerta-surface p-3 text-sm">
                                    <p class="font-semibold text-amerta-navy">
                                        {{ $payment->status === 'TERVERIFIKASI' ? 'Disetujui' : 'Ditolak' }}
                                        oleh {{ $payment->pemeriksa?->nama ?? '—' }}
                                    </p>
                                    <p class="mt-1 text-xs text-amerta-muted">
                                        {{ $payment->diverifikasi_pada ? \Illuminate\Support\Carbon::parse($payment->diverifikasi_pada)->format('d M Y, H:i') : 'Waktu tidak tersedia' }}
                                    </p>
                                    @if ($payment->catatan_verifikasi)
                                        <p class="mt-2 text-amerta-secondary-text">{{ $payment->catatan_verifikasi }}</p>
                                    @endif
                                </div>
                            @elseif ($payment->catatan_verifikasi)
                                <p class="rounded-md bg-amerta-surface p-3 text-sm text-amerta-secondary-text">{{ $payment->catatan_verifikasi }}</p>
                            @endif

                            @if ($loop->first && $payment->status === 'MENUNGGU VERIFIKASI' && $pesanan->status === 'MENUNGGU VERIFIKASI')
                                <div class="grid gap-3 border-t border-amerta-border pt-3 md:grid-cols-2">
                                    <form action="{{ route('admin.pembayaran.approve', $payment) }}" method="POST" class="space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <textarea name="catatan_verifikasi" rows="2" maxlength="2000" placeholder="Catatan (opsional)" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm"></textarea>
                                        <button class="w-full rounded-lg bg-amerta-primary px-3 py-2.5 text-sm font-semibold text-white hover:bg-amerta-hover">Verifikasi pembayaran</button>
                                    </form>
                                    <form action="{{ route('admin.pembayaran.reject', $payment) }}" method="POST" class="space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <textarea name="catatan_verifikasi" rows="2" minlength="5" maxlength="2000" required placeholder="Jelaskan alasan penolakan" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm"></textarea>
                                        <button class="w-full rounded-lg border border-red-200 px-3 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">Tolak pembayaran</button>
                                    </form>
                                </div>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-amerta-muted">Belum ada pembayaran untuk pesanan ini.</p>
                    @endforelse
                </section>
            </div>

            <aside class="h-fit space-y-5 rounded-xl border border-amerta-border bg-white p-5 lg:sticky lg:top-6">
                <div>
                    <h2 class="font-semibold text-amerta-navy">Informasi pemesan</h2>
                    <p class="mt-3 font-medium text-amerta-navy">{{ $pesanan->pengguna?->nama ?? 'Pengguna dihapus' }}</p>
                    <p class="mt-1 break-all text-sm text-amerta-muted">{{ $pesanan->pengguna?->email }}</p>
                    <p class="mt-1 text-sm text-amerta-muted">{{ $pesanan->pengguna?->no_hp ?: 'Nomor telepon belum diisi' }}</p>
                </div>

                @include('admin.pesanan.fulfillment-actions')
            </aside>
        </div>
    </div>
</x-admin-layout>
