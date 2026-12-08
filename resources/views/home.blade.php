<x-layouts.app title="TemanAmerta · Perlengkapan AMERTA">
    <div class="space-y-8 sm:space-y-12">
        <x-home-hero :batch="$batch" />

        @if ($categories->isNotEmpty())
            <section aria-labelledby="home-categories">
                <h2 id="home-categories" class="shop-heading">Belanja per kategori</h2>
                <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($categories as $category)
                        <a class="shop-category-link" href="{{ route('pages.catalog.index', ['kategori' => $category->id_kategori]) }}">
                            <x-category-icon :category="$category->nama" />
                            <span>{{ $category->nama }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
        <section aria-labelledby="best-sellers" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="best-sellers" class="shop-heading">Produk terlaris</h2>
                <a href="{{ route('pages.catalog.index', ['urut' => 'terlaris']) }}" class="text-sm font-semibold text-amerta-primary hover:underline">Lihat semua terlaris</a>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                @forelse ($bestSellers as $product)
                    <x-product-card
                        :product="$product" :rating="$product->ulasan_avg"
                        :title="$product->nama"
                        :availability="$product->statusKatalog()"
                        :category="$product->kategori?->nama ?? 'Umum'"
                        :price-label="$product->varian->pluck('harga')->unique()->count() > 1 ? 'Harga mulai' : 'Harga'"
                        :price="'Rp ' . number_format($product->hargaKatalog(), 0, ',', '.')"
                        :image="$product->gambar ? route('pages.catalog.photo', $product) : null"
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
                    <h2 class="shop-heading">Produk terbaru</h2>
                </div>
                <a href="{{ route('pages.catalog.index') }}" class="text-sm font-semibold text-amerta-primary hover:underline">Lihat semua produk</a>
            </div>

            @if ($featuredProducts->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4">
                    @foreach ($featuredProducts as $product)
                        <x-product-card
                            :product="$product" :rating="$product->ulasan_avg"
                            :badge="$bestSellers->contains('id_produk', $product->id_produk) ? 'Terlaris' : null"
                            :price-label="$product->varian->pluck('harga')->unique()->count() > 1 ? 'Harga mulai' : 'Harga'"
                            :title="$product->nama"
                            :availability="$product->statusKatalog()"
                            :category="$product->kategori?->nama ?? 'Umum'"
                            :price="'Rp ' . number_format((float) $product->hargaKatalog(), 0, ',', '.')"
                            :image="$product->gambar ? route('pages.catalog.photo', $product) : null"
                            :url="route('pages.catalog.show', $product)"
                            :sold-count="$product->total_terjual ?? 0"
                            :rating="$product->ulasan_avg"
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
        <x-ordering-steps />
    </div>
</x-layouts.app>
