@props(['src' => null, 'alt' => '', 'detail' => false])

<div @class(['product-photo', 'product-photo--detail' => $detail])>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $detail ? 'eager' : 'lazy' }}" decoding="async">
    @endif
</div>
