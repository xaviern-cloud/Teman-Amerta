<x-admin-layout>
    <x-slot name="title">Kelola Produk - TemanAmerta</x-slot>
    <x-slot name="header">Produk</x-slot>

    <x-admin-import-actions module="produk" label="Impor produk" />
    <x-admin-import-actions module="varian" label="Impor varian" />

    <div class="space-y-5">
        <x-button href="{{ route('admin.produk.analytics') }}">Lihat analitik produk</x-button>
        @if (session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <section class="flex flex-col gap-4 rounded-xl border border-amerta-border bg-white p-4 shadow-neo-sm sm:flex-row sm:items-end sm:justify-between">
            <form method="GET" action="{{ route('admin.produk.index') }}" class="grid flex-1 gap-3 sm:grid-cols-[minmax(12rem,1fr)_minmax(12rem,16rem)_auto]">
                <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                    <span>Cari produk</span>
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama produk" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                </label>
                <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                    <span>Kategori</span>
                    <select name="kategori" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                        <option value="">Semua kategori</option>
                        @foreach ($kategoriList as $category)
                            <option value="{{ $category->id_kategori }}" @selected((string) request('kategori') === (string) $category->id_kategori)>{{ $category->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="self-end rounded-lg border border-amerta-border px-4 py-2.5 text-sm font-semibold text-amerta-navy hover:bg-amerta-surface">Terapkan</button>
            </form>
            <x-button href="{{ route('admin.produk.create') }}">Tambah produk</x-button>
        </section>

        <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Produk</th>
                            <th class="px-4 py-3 font-semibold">Kategori</th>
                            <th class="px-4 py-3 font-semibold">Harga</th>
                            <th class="px-4 py-3 font-semibold">Stok / varian</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amerta-border">
                        @forelse ($produkList as $product)
                            <tr class="align-middle">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($product->imageUrl(160))
                                            <img src="{{ $product->imageUrl(160) }}" loading="lazy" alt="" class="h-12 w-12 rounded-lg border border-amerta-border object-contain">
                                        @else
                                            <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-amerta-surface text-xs text-amerta-muted">Foto</div>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-amerta-navy">{{ $product->nama }}</p>
                                            <p class="mt-0.5 line-clamp-1 max-w-md text-xs text-amerta-muted">{{ $product->deskripsi }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-amerta-secondary-text">{{ $product->kategori?->nama ?? '—' }}</td>
                                <td class="px-4 py-3 font-semibold text-amerta-navy">Rp {{ number_format((float) $product->harga_dasar, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-amerta-secondary-text">{{ $product->ketersediaan_dasar ?? 0 }} / {{ $product->varian_count }} varian</td>
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $product->status === 'AKTIF',
                                        'bg-amerta-soft text-amerta-muted' => $product->status !== 'AKTIF',
                                    ])>{{ $product->status === 'AKTIF' ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('admin.produk.edit', $product) }}" class="font-semibold text-amerta-primary hover:underline">Edit</a>
                                        <form action="{{ route('admin.produk.destroy', $product) }}" method="POST" onsubmit="return confirm('Hapus produk {{ addslashes($product->nama) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="font-semibold text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-amerta-muted">Belum ada produk. Tambahkan produk pertama untuk mulai mengisi katalog.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($produkList->hasPages())
                <div class="border-t border-amerta-border px-4 py-3">{{ $produkList->links() }}</div>
            @endif
        </section>
    </div>
</x-admin-layout>
