<div class="space-y-4">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <h2 class="shop-heading">Semua Produk</h2>
        <form method="GET" action="{{ route('pages.catalog.index') }}" class="flex w-full min-w-0 flex-wrap items-center gap-2 md:max-w-md" aria-label="Cari produk di katalog" role="search">
            @foreach (\Illuminate\Support\Arr::except($filters + $preferences, 'q') as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <input type="search" aria-label="Cari produk" name="q" maxlength="100" placeholder="Cari produk..." value="{{ $search }}" class="account-input min-w-28 flex-1">
            <button class="rounded-lg border border-amerta-border p-2 text-amerta-navy hover:bg-amerta-soft" type="submit" aria-label="Cari produk">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10" cy="10" r="6"/><path d="m15 15 5 5"/></svg>
            </button>
            @if ($search !== '')
                <a class="text-sm font-semibold text-amerta-primary underline" href="{{ route('pages.catalog.index', \Illuminate\Support\Arr::except($filters + $preferences, 'q')) }}">Hapus kata kunci</a>
            @endif
        </form>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amerta-border pb-3">
        <p class="text-sm text-amerta-secondary-text">
            @if ($produkList->count())
                Menampilkan {{ $produkList->firstItem() }}–{{ $produkList->lastItem() }} dari {{ $produkList->total() }} produk
            @else
                {{ $produkList->total() ? 'Tidak ada produk di halaman ini' : '0 produk ditemukan' }}
            @endif
            @if ($filters)<a class="ml-2 font-semibold text-amerta-primary underline" href="{{ route('pages.catalog.index', $preferences) }}">Reset filter</a>@endif
        </p>
        <form method="GET" action="{{ route('pages.catalog.index') }}" class="flex flex-wrap items-end gap-2">
            @foreach (\Illuminate\Support\Arr::except($filters + $preferences, ['urut', 'jumlah']) as $key => $value)
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
            @endforeach
            <label class="min-w-0 text-sm font-semibold">Urutkan
                        <select name="urut" class="account-input" onchange="this.form.submit();">
                            <option value="nama" @selected($sort === 'nama')>Nama A–Z</option>
                            <option value="terlaris" @selected($sort === 'terlaris')>Terlaris</option>
                            <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
                            <option value="termurah" @selected($sort === 'termurah')>Harga termurah</option>
                            <option value="termahal" @selected($sort === 'termahal')>Harga termahal</option>
                        </select>
                    </label>
            <label class="min-w-0 text-sm font-semibold">Tampilkan
                        <select name="jumlah" class="account-input" onchange="this.form.submit()">
                            @foreach ([12, 24, 36, 48] as $option)
                                <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} produk</option>
                            @endforeach
                        </select>
                    </label>
            <noscript><x-button type="submit">Terapkan</x-button></noscript>
        </form>
        <nav class="motion-tab-group flex gap-2" data-tab-group aria-label="Mode tampilan katalog">
            <span class="motion-tab-indicator" data-tab-indicator aria-hidden="true"></span>
            @foreach (['grid' => ['Grid', 'M3 3h7v7H3zm11 0h7v7h-7zM3 14h7v7H3zm11 0h7v7h-7z'], 'list' => ['Daftar', 'M3 4h5v5H3zm0 11h5v5H3zM12 6h9m-9 11h9'], 'compact' => ['Ringkas', 'M4 6h16M4 12h16M4 18h16']] as $mode => [$label, $icon])
                <a href="{{ route('pages.catalog.index', array_replace($filters + $preferences, ['tampilan' => $mode, 'page' => $produkList->currentPage()])) }}"
                    @if($viewMode === $mode) aria-current="true" @endif title="{{ $label }}" aria-label="{{ $label }}"
                    class="grid h-10 w-10 place-items-center rounded-lg border border-amerta-border hover:bg-amerta-soft focus-visible:outline focus-visible:outline-2 aria-[current=true]:bg-amerta-navy aria-[current=true]:text-white">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                </a>
            @endforeach
        </nav>
    </div>
</div>
