@props(['distribution', 'total'])

<ul class="space-y-2" aria-label="Distribusi rating">
    @foreach (range(5, 1) as $star)
        @php($count = (int) ($distribution[$star] ?? 0))
        <li class="grid grid-cols-[5rem_1fr_2.5rem] items-center gap-2 text-sm">
            <span>{{ $star }} bintang</span>
            <meter min="0" max="{{ max(1, $total) }}" value="{{ $count }}" class="w-full accent-amerta-primary" aria-label="{{ $star }} bintang dari {{ $total }} ulasan">{{ $count }}</meter>
            <span class="text-right">{{ $count }}</span>
        </li>
    @endforeach
</ul>
