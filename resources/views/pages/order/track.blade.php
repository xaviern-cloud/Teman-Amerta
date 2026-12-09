@php($order = $order ?? null)
@php($savedOrders = $savedOrders ?? collect())

<x-layouts.app title="Lacak Pesanan - TemanAmerta">
    <section class="mx-auto max-w-3xl space-y-6">
        @if (session('success'))<div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>@endif
        <header class="space-y-2 text-center">
            <div><span class="anim-box-popup inline-flex items-center rounded-lg border border-amerta-primary/30 bg-amerta-soft px-3 py-1 text-xs font-bold tracking-wide text-amerta-primary">Informasi pesanan</span></div>
            <h1 class="anim-text-flow font-display text-3xl font-bold text-amerta-navy">Lacak pesanan</h1>
            <p class="text-sm text-amerta-muted">Masukkan kode pesanan yang diberikan setelah checkout.</p>
        </header>

        <form action="{{ route('orders.track') }}" method="POST" class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
            @csrf
            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Kode pesanan</span>
                <input name="kode_pesanan" aria-label="Kode pesanan" value="{{ old('kode_pesanan', $order?->kode_pesanan ?? (is_string(request()->query('kode_pesanan')) ? request()->query('kode_pesanan') : '')) }}" maxlength="50" placeholder="Contoh: TA-AB12CD34EF" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 uppercase focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-amerta-primary/40">
                @error('kode_pesanan')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                @if (!$order && filled(request()->query('kode_pesanan')) && !$errors->has('kode_pesanan'))
                    <span role="alert" class="block text-xs text-red-700">Kode pesanan tidak ditemukan. Periksa kembali kode yang dimasukkan.</span>
                @endif
            </label>
            <button type="submit" class="w-full rounded-lg bg-amerta-primary px-4 py-3 text-sm font-semibold text-white transition hover:bg-amerta-primary-hover focus:outline-none focus:ring-[3px] focus:ring-amerta-primary/40">Cek pesanan</button>
        </form>

        @isset($order)
            <article class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-amerta-border pb-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-amerta-muted">{{ $order->kode_pesanan }}</p>
                        <h2 class="mt-1 font-display text-xl font-bold text-amerta-navy">Status: {{ $order->status }}</h2>
                        <p class="mt-1 text-sm text-amerta-muted">Dibuat {{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">{{ $order->pembayaran->first()?->status ?? 'Pembayaran belum tercatat' }}</span>
                </div>
                @if ($order->pembayaran->first()?->catatan_verifikasi && $order->status !== 'PEMBAYARAN DITOLAK')
                    <p class="rounded-lg bg-amerta-soft p-3 text-sm text-amerta-secondary-text">Catatan panitia: {{ $order->pembayaran->first()->catatan_verifikasi }}</p>
                @endif

                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-amerta-navy">Ringkasan barang</h3>
                    @foreach ($order->itemPesanan as $item)
                        <div class="flex items-start justify-between gap-4 text-sm">
                            <span class="text-amerta-secondary-text">{{ $item->nama_produk_transaksi }} @if ($item->nama_varian_transaksi) · {{ $item->nama_varian_transaksi }}@endif × {{ $item->jumlah }}</span>
                            <span class="shrink-0 font-medium text-amerta-navy">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between border-t border-amerta-border pt-4">
                    <span class="font-semibold text-amerta-navy">Total pesanan</span>
                    <strong class="text-lg text-amerta-navy">Rp {{ number_format((float) $order->total_pembayaran, 0, ',', '.') }}</strong>
                </div>
                @if (in_array($order->status, ['SIAP DIAMBIL', 'DIBATALKAN']))
                    @if ((int) auth()->id() === (int) $order->id_pengguna)
                        <x-button href="{{ route('orders.mine.show', $order) }}">{{ $order->status === 'SIAP DIAMBIL' ? 'Lihat lokasi dan jadwal' : 'Lihat rincian pembatalan' }}</x-button>
                    @else
                        <p class="text-sm">Buka Pesanan saya dengan akun pemesan untuk melihat rincian {{ $order->status === 'SIAP DIAMBIL' ? 'pengambilan' : 'pembatalan' }}.</p>
                    @endif
                @endif
                @if ($order->status === \App\Models\Pesanan::WAITING && (int) auth()->id() === (int) $order->id_pengguna)
                    <x-button href="{{ route('orders.mine.show', $order) }}">Lanjut pembayaran</x-button>
                @endif
                @if (auth()->check() && (int) auth()->id() === (int) $order->id_pengguna && $order->status === 'PEMBAYARAN DITOLAK')
                    <form action="{{ route('orders.payment.resubmit', $order) }}" method="POST" enctype="multipart/form-data" class="space-y-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
                        @csrf
                        <div><h3 class="text-sm font-semibold text-amber-900">Unggah bukti pembayaran baru</h3><p class="mt-1 text-xs leading-relaxed text-amber-800">Alasan penolakan: {{ $order->pembayaran->first()?->catatan_verifikasi ?: 'Periksa bukti sebelumnya.' }}</p></div>
                        <input type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required class="w-full rounded-lg border border-amber-200 bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-amerta-primary file:px-3 file:py-2 file:font-semibold file:text-white">
                        <button class="rounded-lg bg-amerta-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-amerta-primary-hover">Kirim bukti baru</button>
                    </form>
                @endif
            </article>
        @endisset

        @auth
            <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg font-bold text-amerta-navy">Pesanan tersimpan di akunmu</h2>
                        <p class="text-xs text-amerta-muted">Pilih langsung tanpa perlu mengetik ulang kode pesanan.</p>
                    </div>
                    <a href="{{ route('orders.mine') }}" class="text-sm font-semibold text-amerta-primary hover:underline">Lihat semua</a>
                </div>

                @if ($savedOrders->isNotEmpty())
                    <div class="divide-y divide-amerta-border">
                        @foreach ($savedOrders as $saved)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-amerta-navy">{{ $saved->kode_pesanan }} <span class="font-normal text-amerta-muted">· {{ $saved->item_pesanan_count }} item</span></p>
                                    <p class="text-xs text-amerta-muted">{{ \Illuminate\Support\Carbon::parse($saved->tanggal_pesanan)->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB · Rp {{ number_format((float) $saved->total_pembayaran, 0, ',', '.') }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full bg-amerta-surface px-2.5 py-1 text-xs font-semibold text-amerta-navy">{{ $saved->status }}</span>
                                    <a href="{{ route('orders.track.form', ['kode_pesanan' => $saved->kode_pesanan]) }}" class="rounded-lg border border-amerta-border px-3 py-1.5 text-xs font-semibold text-amerta-navy hover:bg-amerta-surface">Lacak</a>
                                    <a href="{{ route('orders.mine.show', $saved) }}" class="rounded-lg bg-amerta-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-amerta-primary-hover">Detail</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-amerta-muted">Belum ada pesanan tersimpan di akun ini. <a href="{{ route('pages.catalog.index') }}" class="font-semibold text-amerta-primary hover:underline">Belanja sekarang</a>.</p>
                @endif
            </section>
        @endauth
    </section>
</x-layouts.app>
