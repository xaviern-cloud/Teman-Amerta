@props(['name'])

<svg {{ $attributes->class('shrink-0') }} width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('dashboard')
            <rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/>
            <rect x="3" y="16" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/>
            @break
        @case('produk')
            <path d="m12 3 9 5-9 5-9-5 9-5Zm-9 5v9l9 5 9-5V8m-9 5v9M7.5 5.5l9 5"/>
            @break
        @case('aktif')
            <circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>
            @break
        @case('kategori')
            <path d="M3 4h8l10 10-7 7L3 10V4Z"/><circle cx="7.5" cy="7.5" r="1"/>
            @break
        @case('batch')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-14 4h4m-4 3h7"/>
            @break
        @case('template')
            <rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11m3-7h5m-5 3h3"/>
            @break
        @case('pesanan')
            <path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6"/>
            @break
        @case('pembayaran')
            <path d="M13 18H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5M2 9h18M6 14h3m6 3 2 2 5-6"/>
            @break
        @case('pengguna')
            <circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6m1 3a5 5 0 0 1 4 5v1"/>
            @break
    @endswitch
</svg>
