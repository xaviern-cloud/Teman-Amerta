@props(['src' => null, 'alt' => '', 'detail' => false, 'eager' => false, 'compact' => false])

<div @class(['product-photo', 'product-photo--detail' => $detail])>
    <div class="absolute inset-0 grid place-content-center gap-2 text-center text-xs font-semibold text-amerta-secondary-text">
        <svg @class(['mx-auto text-amerta-primary', 'h-5 w-5' => $compact, 'h-8 w-8' => !$compact]) viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path d="m12 3 9 5v9l-9 5-9-5V8l9-5Zm-9 5 9 5 9-5m-9 5v9" stroke-linejoin="round"/>
        </svg>
        <span @class(['sr-only' => $compact])>Foto belum tersedia</span>
    </div>
    @if ($src)
        <div class="product-photo-skeleton skeleton-box" aria-hidden="true"></div>
        @php
            $isCloudinary = str_contains($src, 'res.cloudinary.com') && str_contains($src, '/image/upload/');
            $srcset = $isCloudinary
                ? preg_replace('~/image/upload/[^/]+/~', '/image/upload/c_limit,w_320,h_320,q_auto,f_auto/', $src) . ' 320w, '
                  . preg_replace('~/image/upload/[^/]+/~', '/image/upload/c_limit,w_640,h_640,q_auto,f_auto/', $src) . ' 640w, '
                  . preg_replace('~/image/upload/[^/]+/~', '/image/upload/c_limit,w_960,h_960,q_auto,f_auto/', $src) . ' 960w'
                : null;
        @endphp
        <img
            data-product-image
            src="{{ $src }}"
            @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $detail ? '(max-width: 1024px) 100vw, 520px' : '(max-width: 640px) 50vw, 280px' }}" @endif
            alt="{{ $alt }}"
            width="640"
            height="640"
            loading="{{ $detail || $eager ? 'eager' : 'lazy' }}"
            decoding="async"
            onerror="this.style.display='none';"
        >
    @endif
    {{ $slot }}
</div>
