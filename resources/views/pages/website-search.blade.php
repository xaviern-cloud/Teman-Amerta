<x-layouts.app title="Cari fitur dan halaman · TemanAmerta">
    <section class="mx-auto max-w-3xl space-y-6">
        <h1 class="shop-heading">Cari fitur dan halaman</h1>
        <form method="GET" class="flex flex-wrap gap-2" role="search" aria-label="Pencarian situs">
            <input class="account-input min-w-32 flex-1" name="q" value="{{ $query }}" type="search" maxlength="100" placeholder="Cari fitur atau halaman..." aria-label="Kata kunci">
            <x-button type="submit">Cari</x-button>
        </form>
        @forelse (collect($results)->groupBy('category') as $category => $entries)
            <div class="space-y-2">
                <h2 class="font-display text-lg font-bold">{{ $category }}</h2>
                @foreach ($entries as $entry)
                    <a class="block rounded-xl border border-amerta-border bg-white p-3 hover:bg-amerta-soft" href="{{ $entry['url'] }}">
                        <span class="block font-semibold">{{ $entry['title'] }}</span>
                        <span class="text-sm text-amerta-secondary-text">{{ $entry['description'] }}</span>
                    </a>
                @endforeach
            </div>
        @empty
            <p class="rounded-xl border border-dashed border-amerta-border bg-amerta-surface p-5">Tidak ada halaman yang cocok. Gunakan pencarian katalog untuk mencari produk.</p>
        @endforelse
    </section>
</x-layouts.app>
