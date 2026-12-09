<x-layouts.app title="Keranjang - TemanAmerta">
    <section class="mx-auto max-w-6xl space-y-6">
        <x-shopping-header>Keranjang belanja</x-shopping-header>

        @if (session('success'))
            <div class="rounded-lg bg-amerta-soft p-4 text-sm text-amerta-navy" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error') && $cart->itemKeranjang->isNotEmpty())
            <div class="rounded-lg bg-amber-50 p-4 text-sm text-amber-800" role="alert">{{ session('error') }}</div>
        @endif
        @error('cart')<div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $message }}</div>@enderror

        @error('jumlah')<p role="alert" class="rounded-lg bg-red-50 p-4 text-sm text-red-700">{{ $message }}</p>@enderror
        @if ($cart->itemKeranjang->isEmpty())
            <div class="grid overflow-hidden rounded-xl border border-amerta-border bg-amerta-surface md:grid-cols-[1.2fr_1fr]">
                <div class="p-6 sm:p-10 lg:p-14">
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-white text-amerta-primary" aria-hidden="true">
                        <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 3h2l2.2 11.2a2 2 0 002 1.6h8.9a2 2 0 001.9-1.4L22 8H6M10 21h.01M18 21h.01"/></svg>
                    </div>
                    <h2 class="mt-5 font-display text-xl font-bold text-amerta-navy">Keranjang masih kosong</h2>
                    <p class="mt-2 text-sm text-amerta-muted">Pilih kebutuhan AMERTA dan PKKMB dari katalog.</p>
                    <x-button :href="route('pages.catalog.index', session('cart.catalog', []))" class="mt-5">Lihat katalog</x-button>
                </div>
                <div class="shop-banner-photo hidden md:block" aria-hidden="true"></div>
            </div>
        @else
            <div class="shopping-layout">
                <div class="min-w-0 space-y-4" data-stagger-grid>
                    @foreach ($cart->itemKeranjang as $item)
                        @php
                            $product = $item->batchProduk?->produk;
                            $price = (float) ($item->varian?->harga ?? $product?->harga_dasar ?? 0);
                        @endphp
                        <article id="barang-{{ $item->getKey() }}" data-cart-item-card data-item-name="{{ $product?->nama ?? 'Produk' }}" data-item-subtotal="{{ $price * $item->jumlah }}" data-item-units="{{ $item->jumlah }}" class="interactive-card scroll-mt-32 space-y-4 rounded-xl border border-amerta-border bg-white p-4 sm:p-6">
                            <div class="flex items-start justify-between gap-3">
                                @if ($product?->status === 'AKTIF' && $product->imageUrl(160))
                                    <div class="w-12 shrink-0 overflow-hidden rounded-lg border border-amerta-border sm:w-20">
                                        <x-product-photo :src="$product->imageUrl(160)" alt="" compact />
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <h2 class="text-lg font-bold tracking-tight text-amerta-navy">{{ $product?->nama ?? 'Produk tidak tersedia' }}</h2>
                                    <p class="mt-1 text-sm text-amerta-muted">
                                        @if ($item->varian) {{ $item->varian->nama }} · @endif
                                        {{ $item->batchProduk?->batch?->nama ?? 'Batch tidak tersedia' }}
                                        @if ($item->templateKustom) · {{ $item->templateKustom->nama_template }}@endif
                                    </p>
                                    <p class="mt-2 text-sm font-semibold text-amerta-navy">Rp {{ number_format($price, 0, ',', '.') }} / unit</p>
                                </div>
                                <form action="{{ route('cart.items.destroy', $item) }}" method="POST" x-motion-undo-cart>
                                    @csrf
                                    @method('DELETE')
                                    <button aria-label="Hapus {{ $product?->nama ?? 'barang' }} dari keranjang" class="min-h-11 rounded px-2 text-sm font-semibold text-amerta-primary hover:bg-amerta-soft">Hapus</button>
                                </form>
                            </div>

                            <div class="flex flex-wrap items-end justify-between gap-3 border-t border-amerta-border pt-3">
                                <div>
                                    <span class="text-xs font-semibold text-amerta-secondary-text">Jumlah</span>
                                    <form action="{{ route('cart.items.update', $item) }}" method="POST" class="mt-1 flex w-fit items-center rounded-lg border border-amerta-border">
                                        @csrf
                                        @method('PATCH')
                                        <button class="quantity-step" name="jumlah" value="{{ $item->jumlah - 1 }}" @disabled($item->jumlah <= 1) aria-label="Kurangi jumlah {{ $product?->nama }}">&minus;</button>
                                        <strong class="min-w-8 text-center tabular-nums">{{ $item->jumlah }}</strong>
                                        <button class="quantity-step" name="jumlah" value="{{ $item->jumlah + 1 }}" @disabled($item->jumlah >= 99) aria-label="Tambah jumlah {{ $product?->nama }}">+</button>
                                    </form>
                                    <details class="mt-1">
                                        <summary class="w-fit cursor-pointer py-2 text-xs font-semibold text-amerta-primary">Isi jumlah lain</summary>
                                        <form action="{{ route('cart.items.update', $item) }}" method="POST" class="flex items-center gap-2 pt-1" data-exact-quantity>
                                            @csrf
                                            @method('PATCH')
                                            <input aria-label="Jumlah {{ $product?->nama }}" type="number" inputmode="numeric" name="jumlah" value="{{ $item->jumlah }}" min="1" max="99" required class="w-20 rounded-lg border-amerta-border">
                                            <button class="min-h-11 rounded-lg border border-amerta-border px-3 text-sm font-semibold">Simpan</button>
                                        </form>
                                    </details>
                                </div>
                                <div class="text-right">
                                    <span class="block text-xs text-amerta-secondary-text">Subtotal</span>
                                    <strong class="text-lg tracking-tight">Rp {{ number_format($price * $item->jumlah, 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <aside class="shopping-summary">
                    <x-shopping-total label="Total sementara" :amount="$subtotal" :units="$cart->itemKeranjang->sum('jumlah')" />
                    <div class="space-y-4 p-5 sm:p-6">
                        <p class="text-sm leading-relaxed text-amerta-secondary-text">Harga dan kuota diperiksa kembali saat checkout.</p>
                        <x-button data-cart-checkout href="{{ route('checkout.show') }}" class="w-full" x-motion-magnetic>Lanjut checkout <span aria-hidden="true">&rarr;</span></x-button>
                        <p data-unsaved-message hidden role="alert" class="text-sm text-amerta-primary">Simpan perubahan jumlah sebelum lanjut checkout.</p>
                        <a href="{{ route('pages.catalog.index', session('cart.catalog', [])) }}" class="shopping-back">Lanjut belanja</a>
                    </div>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.app>
