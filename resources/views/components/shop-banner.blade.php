@props(['catalog' => false])

<header @class(['shop-banner', 'shop-banner--catalog' => $catalog])>
    <div class="shop-banner-copy">
        <h1 class="shop-title">
            @if ($catalog)
                Katalog <em>perlengkapan</em>
            @else
                Perlengkapan <em>AMERTA</em>
            @endif
        </h1>
        @unless ($catalog)
            <p>Pilih pakaian, atribut, dan kebutuhan fakultas untuk kegiatanmu.</p>
            <a class="shop-hero-link" href="{{ route('pages.catalog.index') }}">Buka katalog <span aria-hidden="true">&rarr;</span></a>
        @endunless
    </div>
    <div class="shop-banner-photo" aria-hidden="true"></div>
</header>
