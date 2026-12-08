<x-layouts.app title="Katalog Produk - TemanAmerta">
    <section class="space-y-8">
        <x-shop-banner :catalog="true" />

            <details class="shop-filters shop-search" @if($selectedCategory || $selectedType !== '' || $choice !== '' || $sort !== 'nama' || $availableOnly) open @endif>
                <summary>Filter produk <span class="shop-chevron" aria-hidden="true"></span></summary>
                <form id="catalog-filter" method="GET" action="{{ route('pages.catalog.index') }}" class="grid items-end gap-4 pb-1 sm:grid-cols-2 {{ $isClothingCategory ? 'lg:grid-cols-[1fr_1fr_1fr_1fr_auto_auto]' : 'lg:grid-cols-[1fr_1fr_1fr_auto_auto]' }}">
                    @if ($search !== '')
                        <input type="hidden" name="q" value="{{ $search }}">
                    @endif
                    <label class="min-w-0 text-sm font-semibold">Kategori
                        <select name="kategori" class="account-input"
                            onchange="const j = this.form.querySelector('[name=jenis]'); const p = this.form.querySelector('[name=pilihan]'); if (j) j.value = ''; if (p) p.value = ''; this.form.submit();">
                            <option value="">Semua kategori</option>
                            @foreach ($kategoriList as $category)
                                <option value="{{ $category->id_kategori }}" @selected($selectedCategory === (int) $category->id_kategori)>{{ $category->nama }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if ($isClothingCategory)
                        <label class="min-w-0 text-sm font-semibold">Jenis pakaian
                            <select name="jenis" class="account-input"
                                onchange="const p = this.form.querySelector('[name=pilihan]'); if (p) p.value = ''; this.form.submit();">
                                <option value="">Pilih jenis pakaian</option>
                                <option value="baju" @selected($selectedType === 'baju')>Baju</option>
                                <option value="celana" @selected($selectedType === 'celana')>Celana / Rok</option>
                                <option value="sepatu" @selected($selectedType === 'sepatu')>Sepatu</option>
                            </select>
                        </label>
                    @endif
                    <label class="min-w-0 text-sm font-semibold">Ukuran atau warna
                        <select name="pilihan" class="account-input" @disabled(!$selectedCategory || ($isClothingCategory && $selectedType === '') || $choices->isEmpty())
                            onchange="this.form.submit();">
                            @if (!$selectedCategory)
                                <option value="">Pilih kategori terlebih dahulu</option>
                            @elseif ($isClothingCategory && $selectedType === '')
                                <option value="">Pilih jenis pakaian terlebih dahulu</option>
                            @elseif ($choices->isEmpty())
                                <option value="">Tidak ada varian di kategori ini</option>
                            @else
                                <option value="">Semua pilihan</option>
                                @foreach ($choices as $name)
                                    <option value="{{ $name }}" @selected((string) $choice === (string) $name)>{{ $name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </label>
                    <label class="min-w-0 text-sm font-semibold">Urutkan
                        <select name="urut" class="account-input" onchange="this.form.submit();">
                            <option value="nama" @selected($sort === 'nama')>Nama A–Z</option>
                            <option value="terlaris" @selected($sort === 'terlaris')>Terlaris</option>
                            <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
                            <option value="termurah" @selected($sort === 'termurah')>Harga termurah</option>
                            <option value="termahal" @selected($sort === 'termahal')>Harga termahal</option>
                        </select>
                    </label>
                    <label class="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name="tersedia" value="1" @checked($availableOnly) onchange="this.form.submit();" class="rounded border-amerta-border text-amerta-primary focus:ring-amerta-primary"> Hanya yang bisa dipesan</label>
                    <x-button type="submit" variant="secondary">Terapkan</x-button>
                </form>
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
                    :product="$product"
                    :variant="$matched"
                    :eager="$loop->index < 2"
                    :badge="$bestSellerIds->contains($product->getKey()) ? 'Terlaris' : null"
                    :title="$product->nama"
                    :availability="$status"
                    :choice="$matched?->nama"
                    :category="$product->kategori?->nama ?? 'Umum'"
                    :price-label="$matched ? 'Harga pilihan' : ($product->varian->pluck('harga')->unique()->count() > 1 ? 'Harga mulai' : 'Harga')"
                    :price="'Rp ' . number_format((float) ($matched?->harga ?? $product->hargaKatalog()), 0, ',', '.')"
                    :image="$product->gambar ? route('pages.catalog.photo', $product) : null"
                    :url="route('pages.catalog.show', array_filter(['produk' => $product, 'varian' => $matched?->getKey(), 'filter' => $filters, 'halaman' => $produkList->currentPage() > 1 ? $produkList->currentPage() : null]))"
                    :rating="$product->ulasan_avg"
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
