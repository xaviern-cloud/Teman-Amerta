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
            <x-product-photo :src="$image" :alt="$title" :eager="$eager" :compact="$mode === 'list'">
                @if ($batch)
                    <span class="pointer-events-none absolute left-2 top-2 z-10 max-w-[calc(100%-1rem)] sm:left-2.5 sm:top-2.5 sm:max-w-[140px] truncate rounded-md border-[1.5px] border-[#0F172A] bg-[#FCE34D] px-2 py-0.5 text-[10px] sm:text-[11px] font-extrabold uppercase tracking-tight text-[#153373] shadow-[2px_2px_0_#0F172A] -rotate-1" title="{{ $batch->batch->nama }}">
                        {{ $batch->batch->nama }}
                    </span>
                @endif
                @if ($product)
                    <span class="pointer-events-none absolute bottom-2 right-2 z-10 inline-flex items-center gap-1 rounded-md border border-[#FCE34D]/60 bg-[#153373]/95 px-2 py-0.5 text-[10px] sm:bottom-2.5 sm:right-2.5 sm:text-[11px] font-bold text-white shadow-[2px_2px_0_#0F172A] backdrop-blur-[2px]">
                        <svg class="h-3 w-3 shrink-0 text-[#FCE34D]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                        </svg>
                        <span>{{ number_format((int) $product->unit_terjual, 0, ',', '.') }} terjual</span>
                    </span>
                @endif
            </x-product-photo>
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
            <span class="rounded-md bg-[#ffe259] px-2 py-0.5 text-xs font-bold text-[#153373]">{{ $badge }}</span>
        @endif
        @if (filled($choice))
            <span class="text-xs text-amerta-secondary-text">Pilihan: {{ $choice }}</span>
        @endif
        <div class="mt-auto pt-2">
            <span class="block text-xs text-amerta-secondary-text">{{ $priceLabel }}</span>
            <strong class="shop-card-price">{{ $price }}</strong>
        </div>
        @if ($availability || $remaining !== null)
            <div class="flex flex-wrap items-center gap-1.5">
                @if ($availability)
                    <span @class(['shop-stock', 'shop-stock--open' => $availability === 'Tersedia'])>
                        {{ $availability }}@if ($remaining !== null) &bull; Sisa {{ number_format($remaining, 0, ',', '.') }}@endif
                    </span>
                @elseif ($remaining !== null)
                    <span class="shop-stock">Sisa {{ number_format($remaining, 0, ',', '.') }}</span>
                @endif
            </div>
        @endif
        @if ($mode === 'compact' && $product)
            <span class="text-xs text-amerta-secondary-text">{{ number_format((int) $product->unit_terjual, 0, ',', '.') }} terjual</span>
        @endif
        <span class="mt-1 text-sm font-bold text-amerta-primary">Lihat detail</span>
    </div>
</a>
