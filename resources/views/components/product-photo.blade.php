@props(['src' => null, 'alt' => '', 'detail' => false, 'eager' => false])

<div @class(['product-photo', 'product-photo--detail' => $detail])>
    <div class="absolute inset-0 grid place-content-center gap-2 text-center text-xs font-semibold text-amerta-secondary-text">
        <svg class="mx-auto h-8 w-8 text-amerta-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="m12 3 9 5v9l-9 5-9-5V8l9-5Zm-9 5 9 5 9-5m-9 5v9" stroke-linejoin="round"/>
        </svg>
        Foto belum tersedia
    </div>
    @if ($src)
        <img data-product-image src="{{ $src }}" alt="{{ $alt }}" loading="{{ $detail || $eager ? 'eager' : 'lazy' }}" decoding="async">
    @endif
</div>
