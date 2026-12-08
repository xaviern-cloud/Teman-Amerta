@php
    $progress = match ($pesanan->status) {
        'MENUNGGU VERIFIKASI' => 1,
        'DIPROSES' => 2,
        'SIAP DIAMBIL' => 3,
        'SELESAI' => 4,
        default => 0,
    };
    $steps = ['Menunggu verifikasi', 'Diproses', 'Siap diambil', 'Selesai'];
@endphp

<x-layouts.app :title="$pesanan->kode_pesanan . ' - Pesanan TemanAmerta'">
    <section class="mx-auto max-w-4xl space-y-6">
        @if (session('success'))<div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif

        <div>
            <a href="{{ route('orders.mine') }}" class="text-sm font-semibold text-amerta-muted hover:text-amerta-primary">← Kembali ke pesanan saya</a>
            <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
                <div><p class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Detail pesanan</p><h1 class="mt-1 font-display text-2xl font-bold text-amerta-navy">{{ $pesanan->kode_pesanan }}</h1><p class="mt-1 text-sm text-amerta-muted">{{ \Illuminate\Support\Carbon::parse($pesanan->tanggal_pesanan)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p></div>
                <span class="rounded-full bg-amerta-surface px-3 py-1.5 text-sm font-semibold text-amerta-navy">{{ $pesanan->status }}</span>
            </div>
        </div>

        @if ($progress > 0)
            <section class="rounded-xl border border-amerta-border bg-white p-5 sm:p-6" aria-label="Progres pesanan">
                <ol class="grid gap-4 sm:grid-cols-4">
                    @foreach ($steps as $index => $step)
                        @php $stepNumber = $index + 1; @endphp
                        <li class="flex items-center gap-3 sm:block sm:text-center">
                            <span @class([
                                'flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold sm:mx-auto',
                                'bg-amerta-primary text-white' => $stepNumber <= $progress,
                                'bg-amerta-surface text-amerta-muted' => $stepNumber > $progress,
                            ])>{{ $stepNumber <= $progress ? '✓' : $stepNumber }}</span>
                            <span @class(['text-sm font-medium sm:mt-2 sm:block', 'text-amerta-navy' => $stepNumber <= $progress, 'text-amerta-muted' => $stepNumber > $progress])>{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </section>
        @elseif ($pesanan->status === \App\Models\Pesanan::WAITING)
            @include('pages.order.payment-instructions')
        @elseif ($pesanan->status === \App\Models\Pesanan::EXPIRED)
            <div class="rounded-lg bg-amerta-soft p-4">Batas pembayaran sudah lewat dan stok telah dilepas. Jangan transfer untuk pesanan ini. Jika sudah membayar, hubungi panitia dengan kode pesananmu. <a class="font-semibold underline" href="{{ route('pages.catalog.index') }}">Kembali ke katalog</a></div>
        @elseif ($pesanan->status === 'PEMBAYARAN DITOLAK')
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <strong>Bukti pembayaran ditolak.</strong> {{ $pesanan->pembayaran->first()?->catatan_verifikasi }}
                <a class="block font-semibold underline" href="#unggah-ulang">Kirim bukti pengganti</a>

            </div>
        @endif

        @include('pages.order.fulfillment')
        @if (in_array($pesanan->status, ['MENUNGGU VERIFIKASI', 'DIPROSES', 'SELESAI']))
            <p class="text-sm text-amerta-secondary-text">{{ match ($pesanan->status) {
                'MENUNGGU VERIFIKASI' => 'Bukti sudah diterima. Tunggu pemeriksaan panitia dan cek hasilnya di sini.',
                'DIPROSES' => 'Pembayaran terverifikasi. Tunggu sampai lokasi dan jadwal pengambilan muncul di sini.',
                'SELESAI' => 'Panitia telah mengonfirmasi barang sudah diambil. Simpan kode pesanan sebagai arsip.',
            } }}</p>
        @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_19rem]">
            <div class="space-y-5">
                <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                    <h2 class="font-semibold text-amerta-navy">Barang pesanan</h2>
                    @foreach ($pesanan->itemPesanan as $item)
                        <article class="space-y-3 border-t border-amerta-border pt-4 first:border-0 first:pt-0">
                            <div class="flex items-start justify-between gap-4">
                                <div><h3 class="font-medium text-amerta-navy">{{ $item->nama_produk_transaksi }}{{ $item->nama_varian_transaksi ? ' · ' . $item->nama_varian_transaksi : '' }}</h3><p class="mt-1 text-xs text-amerta-muted">{{ $item->batchProduk?->batch?->nama ?? 'Batch pre-order' }} · {{ $item->jumlah }} unit × Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</p></div>
                                <strong class="shrink-0 text-sm text-amerta-navy">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</strong>
                            </div>
                            @if ($item->nilaiKustomPesanan->isNotEmpty())
                                <div class="space-y-3 rounded-lg bg-amerta-surface p-3">
                                    @foreach ($item->nilaiKustomPesanan->groupBy('nomor_unit') as $unit => $values)
                                        <div class="text-sm"><p class="font-semibold text-amerta-navy">Data unit {{ $unit }}</p>
                                            @foreach ($values as $value)<p class="mt-1 text-amerta-secondary-text"><span class="font-medium">{{ $value->nama_kolom_transaksi }}:</span> {{ $value->referensi_berkas ? 'Berkas sudah diunggah' : ($value->nilai_teks ?: '—') }}</p>@endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @endforeach
                    <div class="flex justify-between border-t border-amerta-border pt-4"><span class="font-semibold text-amerta-navy">Total pembayaran</span><strong class="text-lg text-amerta-navy">Rp {{ number_format((float) $pesanan->total_pembayaran, 0, ',', '.') }}</strong></div>
                </section>

                <section class="space-y-3 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                    <h2 class="font-semibold text-amerta-navy">Riwayat pembayaran</h2>
                    @forelse ($pesanan->pembayaran as $payment)
                        <article class="rounded-lg border border-amerta-border p-3">
                            <div class="flex flex-wrap justify-between gap-2 text-sm"><span class="font-semibold text-amerta-navy">{{ $payment->status }}</span><span class="text-amerta-muted">Rp {{ number_format((float) $payment->nominal_pembayaran, 0, ',', '.') }}</span></div>
                            <p class="mt-1 text-xs text-amerta-muted">{{ $payment->diunggah_pada ? \Illuminate\Support\Carbon::parse($payment->diunggah_pada)->format('d M Y, H:i') : 'Tanggal unggah tidak tersedia' }} · {{ $payment->pengunggah?->nama ?? 'Pengunggah tidak tercatat (data lama)' }}</p>
                            @if ($payment->catatan_verifikasi)<p class="mt-2 rounded-md bg-amerta-surface p-2 text-sm text-amerta-secondary-text">Catatan panitia: {{ $payment->catatan_verifikasi }}</p>@endif
                        </article>
                    @empty
                        <p class="text-sm text-amerta-muted">Belum ada pembayaran.</p>
                    @endforelse
                </section>

                @if ($pesanan->status === 'SELESAI')
                    <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                        <div>
                            <h2 class="font-semibold text-amerta-navy">Feedback &amp; rating produk</h2>
                            <p class="mt-1 text-xs text-amerta-muted">Bagikan pengalamanmu untuk membantu mahasiswa lain memilih perlengkapan.</p>
                        </div>
                        @php
                            $reviewableProducts = $pesanan->itemPesanan
                                ->map(fn ($item) => $item->batchProduk?->produk)
                                ->filter()
                                ->unique('id_produk');
                        @endphp
                        @foreach ($reviewableProducts as $reviewedProduct)
                            @php
                                $existingReview = ($userReviews ?? collect())->get($reviewedProduct->id_produk);
                            @endphp
                            <form action="{{ route('orders.reviews.store', $pesanan) }}" method="POST" class="space-y-3 rounded-lg border border-amerta-border bg-amerta-surface p-4">
                                @csrf
                                <input type="hidden" name="id_produk" value="{{ $reviewedProduct->id_produk }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-semibold text-amerta-navy">{{ $reviewedProduct->nama }}</p>
                                    @if ($existingReview)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">Sudah dinilai ({{ $existingReview->rating }}★)</span>
                                    @endif
                                </div>
                                <div class="grid gap-3 sm:grid-cols-[12rem_1fr]">
                                    <label class="block text-sm font-medium text-amerta-navy">Rating
                                        <select name="rating" required class="account-input">
                                            @for ($star = 5; $star >= 1; $star--)
                                                <option value="{{ $star }}" @selected((int) old('rating', $existingReview?->rating ?? 5) === $star)>{{ $star }} Bintang {{ str_repeat('★', $star) }}</option>
                                            @endfor
                                        </select>
                                    </label>
                                    <label class="block text-sm font-medium text-amerta-navy">Komentar (opsional)
                                        <input type="text" name="komentar" maxlength="1000" value="{{ old('komentar', $existingReview?->komentar) }}" placeholder="Tulis kualitas bahan, ukuran, atau pelayanan..." class="account-input">
                                    </label>
                                </div>
                                <div class="flex justify-end">
                                    <x-button type="submit" variant="secondary">{{ $existingReview ? 'Perbarui feedback' : 'Kirim feedback' }}</x-button>
                                </div>
                            </form>
                        @endforeach
                    </section>
                @endif
            </div>

            <aside class="h-fit space-y-4 rounded-xl border border-amerta-border bg-white p-5 lg:sticky lg:top-24">
                <div><p class="text-sm font-semibold text-amerta-navy">Perlu bantuan?</p><p class="mt-1 text-sm leading-relaxed text-amerta-muted">Sampaikan kode pesanan ini kepada panitia saat bertanya tentang pesananmu.</p></div>
                <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">Kode pesanan</p><p class="mt-1 break-all font-semibold text-amerta-navy">{{ $pesanan->kode_pesanan }}</p></div>

                @if ($pesanan->status === 'PEMBAYARAN DITOLAK')
                    <form id="unggah-ulang" action="{{ route('orders.payment.resubmit', $pesanan) }}" method="POST" enctype="multipart/form-data" class="space-y-3 border-t border-amerta-border pt-4">
                        @csrf
                        <label class="block space-y-1.5 text-sm font-medium text-amerta-navy"><span>Bukti pembayaran baru</span><input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm file:mr-2 file:rounded-md file:border-0 file:bg-amerta-primary file:px-3 file:py-2 file:font-semibold file:text-white"></label>
                        <button class="w-full rounded-lg bg-amerta-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-amerta-primary-hover">Kirim untuk diverifikasi</button>
                    </form>
                @endif
            </aside>
        </div>
    </section>
</x-layouts.app>
