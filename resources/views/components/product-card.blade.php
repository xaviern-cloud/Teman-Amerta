@props([
    'category' => '', 'title' => '', 'choice' => null, 'price' => '',
    'priceLabel' => 'Harga mulai', 'badge' => null, 'availability' => null,
    'image' => null, 'url' => null, 'href' => null,
])

<a href="{{ $href ?? $url }}" class="shop-card" aria-label="{{ $title }}, {{ $priceLabel }} {{ $price }}{{ $availability ? ', ' . $availability : '' }}">
    <x-product-photo :src="$image" :alt="$title" />
    <div class="shop-card-body">
        <span class="text-xs font-medium text-amerta-secondary-text">{{ $category }}</span>
        <h3 class="shop-card-title">{{ $title }}</h3>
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
        @if ($badge)<span class="text-xs font-semibold text-amerta-primary">{{ $badge }}</span>@endif
    </div>
</a>
