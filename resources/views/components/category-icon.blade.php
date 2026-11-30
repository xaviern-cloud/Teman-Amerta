@props(['category' => ''])
<span {{ $attributes->class(['category-icon', 'category-icon--pink' => str_contains(strtolower($category), 'penugasan')]) }} aria-hidden="true">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
        @switch(strtolower($category))
            @case('pakaian')
                <path d="m8 4-5 3-2 4 4 2 2-3v10h10V10l2 3 4-2-2-4-5-3c-.4 2-2 3-4 3S8.4 6 8 4Z"/>
                @break
            @case('atribut')
                <path d="m3 4 8 .2 10 10-7 7-10-10L3 4Z"/><circle cx="8" cy="8.5" r="1.2"/>
                @break
            @case('penugasan amerta')
                <rect x="5" y="3" width="15" height="18" rx="2"/><path d="M9 3v18m3-13h5m-5 4h4"/>
                @break
            @case('penugasan fakultas')
                <rect x="3" y="6" width="18" height="15" rx="2"/><path d="M10 3h4v5h-4zm4 9h4m-4 4h3"/><circle cx="8" cy="13" r="2"/><path d="M5 18c1-3 5-3 6 0"/>
                @break
            @default
                <path d="m12 3 9 5-9 5-9-5 9-5Zm-9 5v9l9 5 9-5V8m-9 5v9"/>
        @endswitch
    </svg>
</span>
