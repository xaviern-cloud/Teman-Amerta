<x-layouts.app :title="$produk->nama . ' - TemanAmerta'">
    <div class="mx-auto max-w-5xl space-y-6">
        <a href="{{ route('pages.catalog.index', $backParams) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-amerta-muted transition hover:text-amerta-primary">
            <span aria-hidden="true">←</span> Kembali ke katalog
        </a>

        <article class="shop-product-layout">
            <div class="min-w-0 space-y-6">
                <x-product-photo :src="$produk->gambar ? route('pages.catalog.photo', $produk) : null" :alt="$produk->nama" :detail="true" />
                <div class="space-y-3">
                    <span class="text-sm font-semibold text-amerta-primary">{{ $produk->kategori?->nama ?? 'Umum' }}</span>
                    <h1 class="font-display text-3xl font-bold leading-tight text-amerta-navy">{{ $produk->nama }}</h1>
                    <p class="whitespace-pre-line leading-relaxed text-amerta-secondary-text">{{ $produk->deskripsi }}</p>
                </div>

                <div class="space-y-3 border-t border-amerta-border pt-5">
                    <h2 class="font-semibold text-amerta-navy">Harga dan ketersediaan</h2>
                    @if ($produk->varian->isNotEmpty())
                        <p class="text-lg font-bold">Mulai Rp {{ number_format($produk->hargaKatalog(), 0, ',', '.') }}</p>
                        <details>
                            <summary class="w-fit cursor-pointer py-3 text-sm font-semibold text-amerta-primary">Lihat stok semua pilihan</summary>
                            <ul aria-label="Pilihan produk dan stok" class="flex flex-wrap gap-2">
                            @foreach ($produk->varian as $variant)
                                <li class="rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm">
                                    <strong>{{ $variant->nama }}</strong>
                                    <span class="text-amerta-muted">· {{ $variant->ketersediaan > 0 ? 'Stok ' . $variant->ketersediaan : 'Habis' }}</span>
                                </li>
                            @endforeach
                            </ul>
                        </details>
                    @else
                        <div class="flex items-center justify-between rounded-lg border border-amerta-border bg-white p-4 text-sm">
                            <strong class="text-lg text-amerta-navy">Rp {{ number_format((float) $produk->harga_dasar, 0, ',', '.') }}</strong>
                            <span class="text-amerta-muted">{{ $produk->ketersediaan_dasar === null ? 'Sesuai kuota batch' : 'Stok ' . $produk->ketersediaan_dasar }}</span>
                        </div>
                    @endif
                </div>

            </div>
            <div class="min-w-0 rounded-xl border border-amerta-border bg-amerta-surface p-5 sm:p-6">
                @php
                    $availableTemplates = $produk->templateKustom->where('status', 'AKTIF');
                    $availableBatchProducts = $produk->batchKatalog->filter(fn ($item) => $item->sisaKuota() > 0);
                @endphp
                @if ($produk->statusKatalog() === 'Tersedia')
                    @guest
                        <div id="pesan" class="scroll-mt-32 space-y-4">
                            <p class="text-sm text-amerta-secondary-text">Masuk untuk memilih opsi pemesanan {{ $produk->nama }}.</p>
                            <x-button :href="route('login', ['produk' => $produk] + \App\Support\CatalogNavigation::detailParams(request()))" class="w-full">Masuk untuk memesan</x-button>
                        </div>
                    @else
                    <form id="pesan" data-product-options data-price="{{ (float) $produk->harga_dasar }}" data-stock="{{ $produk->ketersediaan_dasar === null ? '' : max(0, $produk->ketersediaan_dasar - $cartItems->sum('jumlah')) }}" action="{{ route('cart.items.store', \App\Support\CatalogNavigation::detailParams(request())) }}" method="POST" class="scroll-mt-32 space-y-4">
                        @csrf
                        <h2 class="font-semibold text-amerta-navy">Pilihan pesanan</h2>
                        <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                            <span>Batch pre-order</span>
                            <select name="id_batch_produk" required class="account-input">
                                @foreach ($availableBatchProducts as $batchProduct)
                                    @php
                                        $remaining = $batchProduct->sisaKuota();
                                    @endphp
                                    <option data-remaining="{{ max(0, $remaining - $cartItems->where('id_batch_produk', $batchProduct->getKey())->sum('jumlah')) }}" value="{{ $batchProduct->id_batch_produk }}" @selected((string) old('id_batch_produk') === (string) $batchProduct->id_batch_produk)>{{ $batchProduct->batch->nama }} · sisa {{ $remaining }}</option>
                                @endforeach
                            </select>
                            @error('id_batch_produk')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                        </label>

                        @if ($produk->varian->isNotEmpty())
                            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                                <span>Ukuran atau varian</span>
                                <select name="id_varian" required class="account-input">
                                    <option value="">Pilih ukuran atau varian</option>
                                    @foreach ($produk->varian as $variant)
                                        <option data-stock="{{ max(0, $variant->ketersediaan - $cartItems->where('id_varian', $variant->getKey())->sum('jumlah')) }}" data-price="{{ (float) $variant->harga }}" value="{{ $variant->id_varian }}" @disabled($variant->ketersediaan < 1) @selected((string) old('id_varian', $selectedVariant?->getKey()) === (string) $variant->id_varian)>{{ $variant->nama }} · Rp {{ number_format((float) $variant->harga, 0, ',', '.') }} · stok {{ $variant->ketersediaan }}</option>
                                    @endforeach
                                </select>
                                @error('id_varian')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                        @endif

                        @if ($availableTemplates->isNotEmpty())
                            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                                <span>Template data</span>
                                <select name="id_template_kustom" required class="account-input">
                                    <option value="">Pilih template</option>
                                    @foreach ($availableTemplates as $customTemplate)
                                        <option value="{{ $customTemplate->id_template_kustom }}" @selected((string) old('id_template_kustom', $availableTemplates->count() === 1 ? $availableTemplates->first()->id_template_kustom : '') === (string) $customTemplate->id_template_kustom)>{{ $customTemplate->nama_template }}{{ $customTemplate->fakultas ? ' · ' . $customTemplate->fakultas : '' }}</option>
                                    @endforeach
                                </select>
                                @error('id_template_kustom')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                            </label>
                        @endif

                        <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                            <span>Jumlah</span>
                            <input type="number" name="jumlah" inputmode="numeric" aria-describedby="quantity-help" value="{{ old('jumlah', 1) }}" min="1" max="99" required class="account-input">
                        </label>

                        <p id="quantity-help" class="text-sm text-amerta-secondary-text" aria-live="polite"></p>
                        <a data-view-cart hidden href="{{ route('cart.index') }}" class="text-sm font-semibold text-amerta-primary underline">Lihat isi keranjang</a>
                        @error('jumlah')<p role="alert" class="text-sm text-red-700">{{ $message }}</p>@enderror
                        <div data-quote hidden class="rounded-lg border border-amerta-border bg-white p-3">
                            <span class="text-sm text-amerta-secondary-text">Subtotal barang</span>
                            <output class="float-right font-bold"></output>
                        </div>
                        <button type="submit" class="w-full rounded-lg bg-amerta-primary px-4 py-3 text-sm font-semibold text-white transition hover:bg-amerta-primary-hover focus:outline-none focus:ring-[3px] focus:ring-amerta-primary/40">Tambah ke keranjang</button>
                    </form>
                    @endguest
                @else
                    <div class="mt-auto rounded-lg bg-amerta-soft p-4 text-sm text-amerta-secondary-text">{{ $produk->statusKatalog() }} · Produk ini belum dapat dipesan.</div>
                @endif
            </div>
        </article>

        @if ($produk->batchKatalog->isNotEmpty())
            <section class="space-y-4">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Batch pre-order aktif</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Periode pemesanan dan sisa kuota per batch.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($produk->batchKatalog as $batchProduct)
                        @php
                            $remaining = $batchProduct->sisaKuota();
                        @endphp
                        <article class="rounded-xl border border-amerta-border bg-amerta-surface p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="font-semibold text-amerta-navy">{{ $batchProduct->batch->nama }}</h3>
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-amerta-soft text-amerta-primary' => $remaining > 0,
                                    'bg-amerta-surface text-amerta-muted' => $remaining === 0,
                                ])>{{ $remaining > 0 ? 'Berlangsung' : 'Kuota habis' }}</span>
                            </div>
                            <p class="mt-2 text-sm text-amerta-muted">
                                {{ $batchProduct->batch->tanggal_mulai->format('d M Y') }}–{{ $batchProduct->batch->tanggal_selesai->format('d M Y') }}
                            </p>
                            <p class="mt-4 text-sm font-medium text-amerta-secondary-text">Sisa kuota: <span class="text-amerta-navy">{{ $remaining }} dari {{ $batchProduct->kuota }}</span></p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($produk->templateKustom->isNotEmpty())
            <section class="space-y-4">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Data yang perlu disiapkan</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Informasi ini diisi saat checkout untuk setiap unit produk.</p>
                </div>

                @foreach ($produk->templateKustom as $customTemplate)
                    <article class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-amerta-navy">{{ $customTemplate->nama_template }}</h3>
                                <p class="mt-1 text-sm text-amerta-muted">
                                    {{ $customTemplate->jenis_template }}@if ($customTemplate->fakultas) · {{ $customTemplate->fakultas }}@endif · {{ $customTemplate->tahun }}
                                </p>
                            </div>
                            @if ($customTemplate->hasGuidebookFile())
                                <a href="{{ route('guidebooks.show', $customTemplate) }}" class="text-sm font-semibold text-amerta-primary hover:underline">Buka panduan PDF</a>
                            @endif
                        </div>

                        @if ($customTemplate->kolomKustom->isNotEmpty())
                            <div class="grid gap-4 sm:grid-cols-2">
                                @foreach ($customTemplate->kolomKustom as $field)
                                    <div class="rounded-lg bg-amerta-surface p-3 text-sm">
                                        <p class="font-semibold">{{ $field->nama_kolom }} @if ($field->wajib)<span class="text-xs font-normal text-amerta-primary">(wajib)</span>@endif</p>
                                        @if ($field->petunjuk)<p class="mt-1 text-amerta-secondary-text">{{ $field->petunjuk }}</p>@endif
                                        @if ($field->tipe_masukan === 'select' && $field->opsi_pilihan)<p class="mt-1 text-amerta-secondary-text">Pilihan: {{ implode(', ', $field->opsi_pilihan) }}</p>@endif
                                        @if ($field->aturan_validasi)<p class="mt-1 text-xs text-amerta-muted">{{ $field->aturan_validasi }}</p>@endif
                                    </div>
                                @endforeach
                            </div>
                            <p class="rounded-lg bg-amerta-soft p-3 text-sm text-amerta-secondary-text">Siapkan informasi ini sebelum checkout agar pemesanan lebih cepat.</p>
                        @else
                            <p class="text-sm text-amerta-muted">Template ini belum memiliki field.</p>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif

        <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amerta-border pb-4">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Feedback &amp; ulasan pembeli</h2>
                    <p class="mt-1 text-xs text-amerta-muted">{{ number_format($soldCount) }} terjual · {{ number_format((int) $produk->views_count) }} kali dilihat</p>
                </div>
                @if ($ratingAvg !== null)
                    <div class="rounded-lg bg-amerta-surface px-3.5 py-2 text-sm font-bold text-amerta-navy">
                        ★ {{ number_format($ratingAvg, 1) }} <span class="font-normal text-amerta-muted">({{ $ratingCount }} ulasan)</span>
                    </div>
                @endif
            </div>

            @forelse ($produk->ulasan as $review)
                <article class="space-y-1.5 border-b border-amerta-border pb-3 last:border-0 last:pb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <strong class="text-amerta-navy">{{ $review->pengguna?->nama ?? 'Pembeli' }}</strong>
                        <span class="text-xs font-bold text-amber-700">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                    </div>
                    @if ($review->komentar)
                        <p class="text-sm text-amerta-secondary-text">{{ $review->komentar }}</p>
                    @endif
                    <p class="text-xs text-amerta-muted">{{ $review->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                </article>
            @empty
                <p class="text-sm text-amerta-muted">Belum ada feedback pembeli untuk produk ini.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
