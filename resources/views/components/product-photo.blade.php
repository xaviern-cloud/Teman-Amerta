@props(['src' => null, 'alt' => '', 'detail' => false, 'eager' => false, 'compact' => false])

<div @class(['product-photo', 'product-photo--detail' => $detail])>
    <div class="absolute inset-0 grid place-content-center gap-2 text-center text-xs font-semibold text-amerta-secondary-text">
        <svg @class(['mx-auto text-amerta-primary', 'h-5 w-5' => $compact, 'h-8 w-8' => !$compact]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="m12 3 9 5v9l-9 5-9-5V8l9-5Zm-9 5 9 5 9-5m-9 5v9" stroke-linejoin="round"/>
        </svg>
        <span @class(['sr-only' => $compact])>Foto belum tersedia</span>
    </div>
    @if ($src)
        <img data-product-image src="{{ $src }}" alt="{{ $alt }}" loading="{{ $detail || $eager ? 'eager' : 'lazy' }}" decoding="async">
    @endif
</div>
