<section id="ulasan" class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <h2 class="font-display text-xl font-bold text-amerta-navy">Ulasan pembeli</h2>
            <p class="mt-1 text-sm text-amerta-secondary-text">{{ number_format($soldCount) }} terjual · {{ number_format((int) $produk->views_count) }} kali dilihat</p>
            @if ($ratingAvg !== null)
                <p class="mt-3 text-lg font-bold text-amerta-primary">★ {{ number_format($ratingAvg, 1, ',', '.') }} / 5 · {{ $ratingCount }} ulasan</p>
            @endif
        </div>
        <x-rating-distribution :distribution="$distribution" :total="$ratingCount" />
    </div>

    @if ($ratingCount)
        <form method="GET" action="{{ route('pages.catalog.show', $produk) }}#ulasan" class="flex flex-wrap items-end gap-3">
            @foreach ($backParams as $key => $value)
                @if ($key === 'page')
                    <input type="hidden" name="halaman" value="{{ $value }}">
                @else
                    <input type="hidden" name="filter[{{ $key }}]" value="{{ $value }}">
                @endif
            @endforeach
            @if ($selectedVariant)
                <input type="hidden" name="varian" value="{{ $selectedVariant->getKey() }}">
            @endif
            <label class="grid gap-1 text-sm">Rating
                <select name="bintang" class="account-input">
                    <option value="">Semua ulasan</option>
                    @foreach (range(5, 1) as $star)
                        <option value="{{ $star }}" @selected($stars === $star)>{{ $star }} bintang</option>
                    @endforeach
                </select>
            </label>
            <label class="grid gap-1 text-sm">Urutkan
                <select name="urut_ulasan" class="account-input">
                    <option value="">Terbaru</option>
                    <option value="tertinggi" @selected($sort === 'tertinggi')>Rating tertinggi</option>
                    <option value="terendah" @selected($sort === 'terendah')>Rating terendah</option>
                </select>
            </label>
            <label class="flex min-h-10 items-center gap-2 text-sm"><input type="checkbox" name="dengan_foto" value="1" @checked($withPhoto)> Dengan foto</label>
            <x-button type="submit">Terapkan</x-button>
        </form>
    @endif

    @forelse ($reviews as $review)
        <article class="space-y-2 border-t border-amerta-border pt-4">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <strong>{{ $review->anonim ? 'Pembeli anonim' : (str($review->pengguna?->nama ?? 'Pembeli')->trim()->before(' ')) }}</strong>
                <span class="rounded-md bg-amerta-soft px-2 py-1 text-xs font-semibold">Pembelian terverifikasi</span>
                <span class="text-amber-700" aria-label="{{ $review->rating }} dari 5 bintang">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            </div>
            <p class="text-xs text-amerta-secondary-text">{{ $review->created_at?->timezone('Asia/Jakarta')->format('d M Y') }}{{ $review->itemPesanan?->nama_varian_transaksi ? ' · '.$review->itemPesanan->nama_varian_transaksi : '' }}</p>
            @if ($review->judul)<h3 class="break-words font-semibold">{{ $review->judul }}</h3>@endif
            @if ($review->komentar)<p class="whitespace-pre-line break-words text-sm text-amerta-secondary-text">{{ $review->komentar }}</p>@endif
            @if ($review->foto)
                <a href="{{ route('reviews.photo', $review) }}" class="inline-block rounded-lg focus-visible:outline focus-visible:outline-2">
                    <img loading="lazy" width="112" height="112" class="h-28 w-28 rounded-lg bg-amerta-surface object-contain" src="{{ route('reviews.photo', $review) }}" alt="Lihat foto ulasan">
                </a>
            @endif
        </article>
    @empty
        <p class="rounded-lg bg-amerta-surface p-4 text-sm text-amerta-secondary-text">{{ $ratingCount ? 'Tidak ada ulasan yang sesuai dengan filter.' : 'Belum ada feedback pembeli untuk produk ini.' }}</p>
    @endforelse
    {{ $reviews->links() }}
</section>
