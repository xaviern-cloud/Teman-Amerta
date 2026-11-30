@props(['checkout' => false])

<header class="space-y-4">
    <nav aria-label="Jejak halaman" class="flex flex-wrap items-center gap-2 text-sm text-amerta-secondary-text">
        <a class="hover:text-amerta-primary hover:underline" href="{{ route('pages.catalog.index') }}">Katalog</a>
        <span aria-hidden="true">/</span>
        @if ($checkout)
            <a class="hover:text-amerta-primary hover:underline" href="{{ route('cart.index') }}">Keranjang</a>
            <span aria-hidden="true">/</span><span aria-current="page" class="font-semibold text-amerta-primary">Checkout</span>
        @else
            <span aria-current="page" class="font-semibold text-amerta-primary">Keranjang</span>
        @endif
    </nav>
    <h1 class="text-3xl font-bold leading-tight tracking-tight text-amerta-navy sm:text-4xl">{{ $slot }}</h1>
</header>
