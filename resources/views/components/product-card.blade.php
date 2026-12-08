@props([
    'category' => '', 'title' => '', 'choice' => null, 'price' => '',
    'priceLabel' => 'Harga mulai', 'badge' => null, 'availability' => null,
    'image' => null, 'url' => null, 'href' => null,
    'product' => null, 'variant' => null, 'eager' => false, 'rating' => null, 'mode' => 'grid',
])

@php
    $batch = $product?->batchKatalog->first(fn ($entry) => $entry->sisaKuota() > 0)
        ?? $product?->batchKatalog->first();
    $stock = $variant?->ketersediaan ?? ($product?->varian->isEmpty() ? $product->ketersediaan_dasar : $product?->varian->sum('ketersediaan'));
    $remaining = $batch ? min($batch->sisaKuota(), $stock ?? $batch->sisaKuota()) : null;
@endphp

<a href="{{ $href ?? $url }}" class="shop-card shop-card--{{ $mode }} interactive-card"
   @if ($mode === 'grid') data-tilt @endif
   aria-label="{{ $title }}, {{ $priceLabel }} {{ $price }}{{ $availability ? ', ' . $availability : '' }}">
    @if ($mode !== 'compact')
        <div @class(['w-full' => $mode === 'grid', 'w-20 shrink-0 self-start sm:w-36' => $mode === 'list'])>
            <x-product-photo :src="$image" :alt="$title" :eager="$eager" :compact="$mode === 'list'" />
        </div>
    @endif
    <div class="shop-card-body">
        <div class="flex w-full flex-wrap items-center justify-between gap-2">
            <span class="text-xs font-medium text-amerta-secondary-text">{{ $category }}</span>
            @if ($rating)
                <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-700"><span aria-hidden="true">★</span> {{ number_format((float) $rating, 1, ',', '.') }} <span class="font-normal text-amerta-secondary-text">({{ $product?->ulasan_count ?? 0 }} ulasan)</span></span>
            @elseif ($product)
                <span class="text-xs text-amerta-secondary-text">Belum ada ulasan</span>
            @endif
        </div>
        <h3 class="shop-card-title">{{ $title }}</h3>
        @if ($mode === 'list' && $product)
            <p class="line-clamp-2 break-words text-xs text-amerta-secondary-text">{{ $product->deskripsi }}</p>
        @elseif ($mode === 'compact' && !$choice && $product?->varian->isNotEmpty())
            <p class="line-clamp-2 text-xs text-amerta-secondary-text">{{ $product->varian->count() }} varian</p>
        @endif
        @if ($badge)
            <span class="rounded-md bg-[#ffe259] px-2 py-0.5 text-xs font-bold text-amerta-navy">{{ $badge }}</span>
        @endif
        @if (filled($choice))
            <span class="text-xs text-amerta-secondary-text">Pilihan: {{ $choice }}</span>
        @endif
        <div class="mt-auto pt-2">
            <span class="block text-xs text-amerta-secondary-text">{{ $priceLabel }}</span>
            <strong class="shop-card-price">{{ $price }}</strong>
        </div>
        @if ($availability)
            <span @class(['shop-stock', 'shop-stock--open' => $availability === 'Tersedia'])>{{ $availability }}</span>
        @endif
        @if ($batch)
            <span class="line-clamp-2 text-xs text-amerta-secondary-text">{{ $batch->batch->nama }}</span>
        @endif
        @if ($availability === 'Tersedia' && $remaining !== null)
            <span class="text-xs text-amerta-secondary-text">Sisa {{ $remaining }} unit pada batch ini</span>
        @endif
        @if ($product)
            <span class="text-xs text-amerta-secondary-text">{{ number_format((int) $product->unit_terjual, 0, ',', '.') }} terjual{{ $product->bisa_kustom ? ' · Bisa dikustom' : '' }}</span>
        @endif
        <span class="mt-1 text-sm font-bold text-amerta-primary">Lihat detail</span>
    </div>
</a>
