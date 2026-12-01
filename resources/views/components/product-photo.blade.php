@props(['src' => null, 'alt' => '', 'detail' => false])

<div @class(['product-photo', 'product-photo--detail' => $detail])>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $detail ? 'eager' : 'lazy' }}" decoding="async">
    @else
        <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-amerta-surface p-4 text-center text-amerta-navy/60">
            <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="3" />
                <circle cx="8.5" cy="10.5" r="1.5" />
                <path d="m21 16-5-5-4 4-2-2-7 6" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="text-xs font-semibold">Foto produk belum diunggah</span>
        </div>
    @endif
</div>
