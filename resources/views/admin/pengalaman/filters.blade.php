@if (isset($products))
    <label class="grid gap-1 text-sm">Cari ulasan
        <input type="search" name="q" maxlength="100" class="account-input" value="{{ $filters['q'] ?? '' }}">
    </label>
    <label class="grid gap-1 text-sm">Produk
        <select name="produk" class="account-input"><option value="">Semua produk</option>
            @foreach ($products as $product)
                <option value="{{ $product->getKey() }}" @selected((int) ($filters['produk'] ?? 0) === $product->getKey())>{{ $product->nama }}</option>
            @endforeach
        </select>
    </label>
    <label class="grid gap-1 text-sm">Urutan
        <select name="urut" class="account-input"><option value="terbaru">Terbaru</option><option value="terlama" @selected(($filters['urut'] ?? null) === 'terlama')>Terlama</option></select>
    </label>
@endif
<label class="grid gap-1 text-sm">Rating
    <select name="rating" class="account-input"><option value="">Semua rating</option>
        @foreach (range(5, 1) as $rating)
            <option value="{{ $rating }}" @selected((int) ($filters['rating'] ?? 0) === $rating)>{{ $rating }} bintang</option>
        @endforeach
    </select>
</label>
<label class="grid gap-1 text-sm">Status
    <select name="status" class="account-input"><option value="">Semua status</option>
        @foreach ($statusLabels as $value => $label)
            <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
<label class="grid gap-1 text-sm">Periode
    <select name="periode" class="account-input"><option value="">Semua waktu</option>
        @foreach ([7, 30] as $days)
            <option value="{{ $days }}" @selected((int) ($filters['periode'] ?? 0) === $days)>{{ $days }} hari</option>
        @endforeach
    </select>
</label>
<x-button type="submit">Terapkan</x-button>
