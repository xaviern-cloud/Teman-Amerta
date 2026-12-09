<x-layouts.app title="TemanAmerta · Perlengkapan AMERTA">
    <div class="space-y-8 sm:space-y-12">
        <x-home-hero :batch="$batch" />

        {{-- Running News Ticker (Single-Line Seamless Infinite Marquee) --}}
        <div class="amerta-news-ticker" role="region" aria-label="Informasi dan pengumuman penting">
            <div class="amerta-ticker-track">
                @for ($track = 0; $track < 2; $track++)
                    <div class="amerta-ticker-group shrink-0 whitespace-nowrap" @if ($track === 1) aria-hidden="true" @endif>
                        <a href="{{ route('panduan_buku_fakultas') }}" class="amerta-ticker-item shrink-0 whitespace-nowrap" @if ($track === 1) tabindex="-1" @endif>
                            <span class="shrink-0 text-[#153373]" aria-hidden="true">★</span>
                            <span>PANDUAN PERLENGKAPAN OSPEK, CETAK ID CARD &amp; ATRIBUT EVENT KAMPUS</span>
                        </a>
                        <a href="{{ route('pages.catalog.index') }}" class="amerta-ticker-item shrink-0 whitespace-nowrap" @if ($track === 1) tabindex="-1" @endif>
                            <span class="shrink-0 text-[#d45990]" aria-hidden="true">★</span>
                            <span>BISA KUSTOM NAMA, NIM &amp; DESAIN ATRIBUT</span>
                        </a>
                        <a href="{{ route('pages.catalog.index', ['urut' => 'terlaris']) }}" class="amerta-ticker-item shrink-0 whitespace-nowrap" @if ($track === 1) tabindex="-1" @endif>
                            <span class="shrink-0 text-[#153373]" aria-hidden="true">★</span>
                            <span>SISTEM BATCH PRE-ORDER TERJADWAL</span>
                        </a>
                        <a href="{{ route('orders.track.form') }}" class="amerta-ticker-item shrink-0 whitespace-nowrap" @if ($track === 1) tabindex="-1" @endif>
                            <span class="shrink-0 text-[#d45990]" aria-hidden="true">★</span>
                            <span>CEK KUOTA BATCH AKTIF</span>
                        </a>
                    </div>
                @endfor
            </div>
        </div>

        {{-- Live Batch Urgency Strip --}}
        @if ($batch)
            @php
                $urgencyCapacity = (int) $batch->batchProduk->sum('kuota');
                $urgencyBooked = (int) $batch->batchProduk->sum('terpesan');
                $urgencyRemaining = max(0, $urgencyCapacity - $urgencyBooked);
                $urgencyPercent = $urgencyCapacity > 0 ? min(100, round(100 * $urgencyBooked / $urgencyCapacity)) : 0;
            @endphp
            <section class="flex flex-col gap-4 rounded-xl border-2 border-amerta-navy bg-amerta-surface p-4 shadow-[4px_4px_0_#153373] sm:flex-row sm:items-center sm:justify-between sm:p-5" aria-label="Status batch pre-order aktif">
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-md border border-amerta-navy bg-[#ffe259] px-2 py-0.5 text-[11px] font-extrabold uppercase text-[#153373]">Batch Aktif</span>
                        <strong class="font-display text-base font-bold text-amerta-navy">{{ $batch->nama }}</strong>
                        <span class="text-xs font-semibold text-amerta-primary">· Tutup {{ $batch->tanggal_selesai->locale('id')->translatedFormat('j M Y') }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="h-2.5 flex-1 overflow-hidden rounded-full border border-amerta-navy bg-white">
                            <div class="h-full bg-[#d45990]" style="width: {{ $urgencyPercent }}%"></div>
                        </div>
                        <span class="shrink-0 text-xs font-bold text-amerta-navy tabular-nums">Sisa {{ number_format($urgencyRemaining) }} kuota</span>
                    </div>
                </div>
                <x-button href="{{ route('pages.catalog.index') }}" class="shrink-0">Pesan Sebelum Tutup &rarr;</x-button>
            </section>
        @endif

        @if ($categories->isNotEmpty())
            <section aria-labelledby="home-categories">
                <h2 id="home-categories" class="shop-heading anim-text-flow">Belanja per kategori</h2>
                <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4" data-stagger-grid>
                    @foreach ($categories as $category)
                        <a class="shop-category-link interactive-card" href="{{ route('pages.catalog.index', ['kategori' => $category->id_kategori]) }}">
                            <x-category-icon :category="$category->nama" />
                            <span>{{ $category->nama }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Auto-Sliding Product Showcase --}}
        @if (($showcaseProducts ?? collect())->isNotEmpty())
            <section aria-labelledby="home-showcase" class="space-y-4"
                x-data="productShowcase({{ $showcaseProducts->count() }})"
                x-on:mouseenter="onHoverEnter()"
                x-on:mouseleave="onHoverLeave()"
                x-on:focusin="pause()"
                x-on:focusout="resume()">
                <div>
                    <h2 id="home-showcase" class="shop-heading anim-text-flow">Showcase perlengkapan pilihan</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Geser atau gunakan tombol untuk menelusuri produk unggulan AMERTA.</p>
                </div>

                <div class="amerta-showcase-stage">
                    <button type="button" x-show="canLoop" x-on:click="prev(true)" class="amerta-showcase-arrow amerta-showcase-arrow--prev" aria-label="Slide produk sebelumnya">
                        <span aria-hidden="true">&larr;</span>
                    </button>

                    <button type="button" x-show="canLoop" x-on:click="next(true)" class="amerta-showcase-arrow amerta-showcase-arrow--next" aria-label="Slide produk berikutnya">
                        <span aria-hidden="true">&rarr;</span>
                    </button>

                    <div class="amerta-showcase-viewport"
                        x-ref="viewport"
                        x-on:pointerdown="onPointerDown($event)"
                        x-on:pointermove="onPointerMove($event)"
                        x-on:pointerup="onPointerUp($event)"
                        x-on:pointercancel="onPointerUp($event)">
                        <div class="amerta-showcase-track"
                            x-ref="track"
                            :class="{ 'is-instant': isInstant, 'is-dragging': isDragging }"
                            :style="trackStyle()">
                            @foreach ($showcaseProducts as $product)
                                <div class="amerta-showcase-slide"
                                    :class="{ 'is-active': canLoop && index === {{ $loop->index }}, 'is-paused': paused }">
                                    <div class="amerta-showcase-card-shell">
                                        <template x-for="k in (canLoop && index === {{ $loop->index }} ? [progressKey] : [])" :key="k">
                                            <svg class="amerta-showcase-border-svg" aria-hidden="true" preserveAspectRatio="none">
                                                <defs>
                                                    <linearGradient id="amerta-border-grad-{{ $loop->index }}" x1="0%" y1="0%" x2="100%" y2="100%">
                                                        <stop offset="0%" stop-color="#FCE34D" />
                                                        <stop offset="100%" stop-color="#D45990" />
                                                    </linearGradient>
                                                </defs>
                                                <rect class="amerta-showcase-border-rect"
                                                    x="1.5" y="1.5"
                                                    width="calc(100% - 3px)" height="calc(100% - 3px)"
                                                    rx="12" ry="12"
                                                    pathLength="100"
                                                    stroke="url(#amerta-border-grad-{{ $loop->index }})" />
                                            </svg>
                                        </template>
                                        <x-product-card
                                            :product="$product" :rating="$product->ulasan_avg"
                                            :badge="$bestSellers->contains('id_produk', $product->id_produk) ? 'Terlaris' : ($product->bisa_kustom ? 'Bisa Kustom' : null)"
                                            :price-label="$product->varian->pluck('harga')->unique()->count() > 1 ? 'Harga mulai' : 'Harga'"
                                            :title="$product->nama"
                                            :availability="$product->statusKatalog()"
                                            :category="$product->kategori?->nama ?? 'Umum'"
                                            :price="'Rp ' . number_format((float) $product->hargaKatalog(), 0, ',', '.')"
                                            :image="$product->imageUrl()"
                                            :url="route('pages.catalog.show', $product)"
                                        />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-center gap-2 pt-1" role="tablist" aria-label="Indikator slide showcase">
                    <template x-for="dot in pages()" :key="dot">
                        <button type="button"
                            class="amerta-showcase-dot"
                            :class="{ 'is-active': index === (dot - 1) }"
                            x-on:click="goTo(dot - 1)"
                            :aria-label="'Slide ' + dot"
                            :aria-selected="index === (dot - 1)"></button>
                    </template>
                </div>
            </section>
        @endif

        <section aria-labelledby="best-sellers" class="scroll-mt-36 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="best-sellers" class="shop-heading anim-text-flow">Produk terlaris</h2>
                <a href="{{ route('pages.catalog.index', ['urut' => 'terlaris']) }}" class="text-sm font-semibold text-amerta-primary hover:underline">Lihat semua terlaris</a>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4" data-stagger-grid>
                @forelse ($bestSellers as $product)
                    <x-product-card
                        :product="$product" :rating="$product->ulasan_avg"
                        :title="$product->nama"
                        :availability="$product->statusKatalog()"
                        :category="$product->kategori?->nama ?? 'Umum'"
                        :price-label="$product->varian->pluck('harga')->unique()->count() > 1 ? 'Harga mulai' : 'Harga'"
                        :price="'Rp ' . number_format($product->hargaKatalog(), 0, ',', '.')"
                        :image="$product->imageUrl()"
                        :url="route('pages.catalog.show', $product)"
                        badge="Terlaris"
                    />
                @empty
                    <p class="col-span-full rounded-xl border border-dashed border-amerta-border bg-amerta-surface p-5 text-sm text-amerta-secondary-text">Belum ada produk tersedia dengan penjualan selesai.</p>
                @endforelse
            </div>
        </section>

        <section id="katalog" class="space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div class="space-y-2">
                    <h2 class="shop-heading anim-text-flow">Produk terbaru</h2>
                </div>
                <a href="{{ route('pages.catalog.index') }}" class="text-sm font-semibold text-amerta-primary hover:underline">Lihat semua produk</a>
            </div>

            @if ($featuredProducts->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4" data-stagger-grid>
                    @foreach ($featuredProducts as $product)
                        <x-product-card
                            :product="$product" :rating="$product->ulasan_avg"
                            :badge="$bestSellers->contains('id_produk', $product->id_produk) ? 'Terlaris' : null"
                            :price-label="$product->varian->pluck('harga')->unique()->count() > 1 ? 'Harga mulai' : 'Harga'"
                            :title="$product->nama"
                            :availability="$product->statusKatalog()"
                            :category="$product->kategori?->nama ?? 'Umum'"
                            :price="'Rp ' . number_format((float) $product->hargaKatalog(), 0, ',', '.')"
                            :image="$product->imageUrl()"
                            :url="route('pages.catalog.show', $product)"
                            :sold-count="$product->total_terjual ?? 0"
                        />
                    @endforeach
                </div>
            @else
                <div class="rounded-lg border border-dashed border-amerta-border bg-amerta-surface p-8 text-center">
                    <h3 class="font-display text-lg font-bold text-amerta-navy">Produk sedang disiapkan</h3>
                    <p class="mt-2 text-sm text-amerta-muted">Silakan kunjungi kembali katalog nanti.</p>
                </div>
            @endif
        </section>

        {{-- 3-Step Pre-Order Flow --}}
        <section aria-labelledby="preorder-flow-title" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <span class="anim-box-popup inline-block rounded-lg border border-amerta-navy bg-[#ffe259] px-2.5 py-0.5 text-xs font-extrabold uppercase text-[#153373]">Cara Pesan di TemanAmerta</span>
                    <h2 id="preorder-flow-title" class="mt-2 font-display text-2xl font-bold text-amerta-navy sm:text-3xl">3 Langkah Ringkas Pre-Order</h2>
                </div>
            </div>
            <div class="grid gap-4 md:grid-cols-3" data-stagger-grid>
                <article class="interactive-card rounded-xl border-2 border-amerta-navy bg-[#153373] p-5 text-white shadow-[4px_4px_0_#0b1220]">
                    <span class="inline-block rounded-md bg-[#ffe259] px-2 py-0.5 font-display text-xs font-extrabold text-[#153373]">01</span>
                    <h3 class="mt-3 font-display text-lg font-bold">Pilih &amp; Kustom</h3>
                    <p class="mt-1.5 text-sm text-white/85">Pilih perlengkapan AMERTA sesuai fakultasmu dan lengkapi data atau pas foto per unit.</p>
                </article>
                <article class="interactive-card rounded-xl border-2 border-amerta-navy bg-[#d45990] p-5 text-white shadow-[4px_4px_0_#153373]">
                    <span class="inline-block rounded-md bg-[#ffe259] px-2 py-0.5 font-display text-xs font-extrabold text-[#153373]">02</span>
                    <h3 class="mt-3 font-display text-lg font-bold">Bayar &amp; Kunci Kuota</h3>
                    <p class="mt-1.5 text-sm text-white/95">Selesaikan pembayaran QRIS/VA via Midtrans atau transfer manual sebelum batas waktu habis.</p>
                </article>
                <article class="interactive-card rounded-xl border-2 border-amerta-navy bg-[#ffe259] p-5 text-[#153373] shadow-[4px_4px_0_#153373]">
                    <span class="inline-block rounded-md bg-[#153373] px-2 py-0.5 font-display text-xs font-extrabold text-white">03</span>
                    <h3 class="mt-3 font-display text-lg font-bold">Produksi &amp; Kirim</h3>
                    <p class="mt-1.5 text-sm text-[#153373]/90">Pantau status pesananmu sampai siap diambil sesuai jadwal resmi di kampus.</p>
                </article>
            </div>
        </section>

        {{-- Verified Buyer Highlights --}}
        @if (($verifiedReviews ?? collect())->isNotEmpty())
            <section aria-labelledby="home-reviews" class="space-y-4">
                <div>
                    <h2 id="home-reviews" class="shop-heading anim-text-flow">Kata Pembeli Terverifikasi</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Ulasan terverifikasi dari pelanggan yang sudah menerima pesanan.</p>
                </div>
                <div class="grid gap-4 md:grid-cols-3" data-stagger-grid>
                    @foreach ($verifiedReviews as $review)
                        <article class="interactive-card flex flex-col justify-between rounded-xl border-2 border-amerta-navy bg-white p-5 shadow-[4px_4px_0_#153373]">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-amber-600" aria-label="Rating {{ $review->rating }} dari 5">
                                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                                    </span>
                                    <span class="rounded bg-amerta-soft px-2 py-0.5 text-[11px] font-bold text-amerta-primary">Terverifikasi</span>
                                </div>
                                @if ($review->judul)
                                    <h3 class="mt-2 font-bold text-amerta-navy">{{ $review->judul }}</h3>
                                @endif
                                <p class="mt-2 text-sm leading-relaxed text-amerta-secondary-text">
                                    “{{ $review->komentar ?: 'Produk sesuai ekspektasi dan pengerjaan rapi.' }}”
                                </p>
                            </div>
                            <div class="mt-4 border-t border-amerta-border pt-3 text-xs">
                                <p class="font-bold text-amerta-navy">{{ $review->anonim ? 'Pembeli Terverifikasi (Anonim)' : ($review->pengguna?->nama ?? 'Pelanggan TemanAmerta') }}</p>
                                @if ($review->produk)
                                    <a href="{{ route('pages.catalog.show', $review->produk) }}" class="text-amerta-primary hover:underline">{{ $review->produk->nama }}</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <x-ordering-steps />
    </div>
</x-layouts.app>
