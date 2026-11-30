<x-layouts.app title="Katalog Produk - TemanAmerta">
    <section class="space-y-8">
        <x-shop-banner :catalog="true" />

            <details class="shop-filters shop-search" @if($selectedCategory || $choice !== '' || $availableOnly) open @endif>
                <summary>Filter produk <span class="shop-chevron" aria-hidden="true"></span></summary>
                <div class="grid items-end gap-4 pb-1 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto_auto]">
                    <label class="min-w-0 text-sm font-semibold">Kategori
                        <select form="catalog-search" name="kategori" class="account-input">
                            <option value="">Semua kategori</option>
                            @foreach ($kategoriList as $category)
                                <option value="{{ $category->id_kategori }}" @selected($selectedCategory === (int) $category->id_kategori)>{{ $category->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="min-w-0 text-sm font-semibold">Ukuran atau varian
                        <select form="catalog-search" name="pilihan" class="account-input">
                            <option value="">Semua pilihan</option>
                            @foreach ($choices as $name)
                                <option value="{{ $name }}" @selected((string) $choice === (string) $name)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="flex min-h-11 items-center gap-2 text-sm"><input form="catalog-search" type="checkbox" name="tersedia" value="1" @checked($availableOnly) class="rounded border-amerta-border text-amerta-primary focus:ring-amerta-primary"> Hanya yang bisa dipesan</label>
                    <x-button type="submit" form="catalog-search" variant="secondary">Terapkan</x-button>
                </div>
            </details>

        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="shop-heading">{{ $filters ? 'Hasil pencarian' : 'Semua produk' }}</h2>
            <div class="flex items-center gap-3 text-sm"><span>{{ $produkList->total() }} produk</span>
                @if ($filters)<a href="{{ route('pages.catalog.index') }}" class="font-semibold text-amerta-primary underline underline-offset-4">Reset filter</a>@endif
            </div>
        </div>
        @if (session('success'))
            <div class="rounded-lg border border-amerta-border bg-amerta-soft p-4 text-sm font-medium text-amerta-navy" role="status">{{ session('success') }}</div>
        @endif

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            @forelse ($produkList as $product)
                @php
                    $matched = $choice !== '' ? $product->varian->firstWhere('nama', $choice) : null;
                    $status = $product->statusKatalog();
                    if ($matched && $matched->ketersediaan < 1 && $status === 'Tersedia') {
                        $status = 'Pilihan habis';
                    }
                @endphp
                <x-product-card
                    :title="$product->nama"
                    :availability="$status"
                    :choice="$matched?->nama"
                    :category="$product->kategori?->nama ?? 'Umum'"
                    :price-label="$matched ? 'Harga pilihan' : 'Harga mulai'"
                    :price="'Rp ' . number_format((float) ($matched?->harga ?? $product->hargaKatalog()), 0, ',', '.')"
                    :image="$product->gambar ? route('pages.catalog.photo', $product) : null"
                    :url="route('pages.catalog.show', array_filter(['produk' => $product, 'varian' => $matched?->getKey(), 'filter' => $filters, 'halaman' => $produkList->currentPage() > 1 ? $produkList->currentPage() : null]))"
                />
            @empty
                <div class="rounded-lg border border-dashed border-amerta-border bg-amerta-surface p-10 text-center col-span-full">
                    <h2 class="font-display text-xl font-bold text-amerta-navy">{{ $filters ? 'Tidak ada produk yang cocok' : 'Produk belum tersedia' }}</h2>
                    <p class="mt-2 text-sm text-amerta-muted">{{ $filters ? 'Coba nama lain atau ubah filter di atas.' : 'Silakan cek kembali nanti.' }}</p>
                </div>
            @endforelse
        </div>

        @if ($produkList->hasPages())
            <div class="pt-2">{{ $produkList->links() }}</div>
        @endif
    </section>
</x-layouts.app>
