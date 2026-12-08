@props([
    'category' => '', 'title' => '', 'choice' => null, 'price' => '',
    'priceLabel' => 'Harga mulai', 'badge' => null, 'availability' => null,
    'image' => null, 'url' => null, 'href' => null,
    'soldCount' => 0, 'rating' => null,
])

<a href="{{ $href ?? $url }}" class="shop-card" aria-label="{{ $title }}, {{ $priceLabel }} {{ $price }}{{ $availability ? ', ' . $availability : '' }}">
    <x-product-photo :src="$image" :alt="$title" />
    <div class="shop-card-body">
        <div class="flex w-full items-center justify-between gap-2">
            <span class="text-xs font-medium text-amerta-secondary-text">{{ $category }}</span>
            @if ($rating)
                <span class="inline-flex items-center gap-0.5 text-xs font-bold text-amber-700">★ {{ number_format((float) $rating, 1) }}</span>
            @endif
        </div>
        <h3 class="shop-card-title">{{ $title }}</h3>
        @if (filled($choice))
            <span class="text-xs text-amerta-secondary-text">Pilihan: {{ $choice }}</span>
        @endif
        <div class="mt-auto pt-2">
            <span class="block text-xs text-amerta-secondary-text">{{ $priceLabel }}</span>
            <strong class="shop-card-price">{{ $price }}</strong>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($availability)
                <span @class(['shop-stock', 'shop-stock--open' => $availability === 'Tersedia'])>{{ $availability }}</span>
            @endif
            @if ((int) $soldCount > 0)
                <span class="rounded bg-amerta-surface px-2 py-0.5 text-[11px] font-semibold text-amerta-navy">{{ (int) $soldCount }} terjual</span>
            @endif
        </div>
        @if ($badge)<span class="text-xs font-semibold text-amerta-primary">{{ $badge }}</span>@endif
    </div>
</a>
