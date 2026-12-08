<x-admin-layout>
    <x-slot name="title">Kategori - TemanAmerta</x-slot>
    <x-slot name="header">Kategori</x-slot>

    <x-admin-import-actions module="kategori" label="Impor kategori" />

    <div class="grid gap-6 xl:grid-cols-[minmax(18rem,0.8fr)_minmax(0,1.7fr)]">
        <section class="h-fit space-y-5 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm">
            <div>
                <h2 class="font-display text-lg font-bold text-amerta-navy">Tambah kategori</h2>
                <p class="mt-1 text-sm text-amerta-muted">Kelompokkan produk supaya mudah ditemukan.</p>
            </div>

            @if (session('success'))
                <div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">{{ session('error') }}</div>
            @endif

            <form action="{{ route('admin.kategori.store') }}" method="POST" class="space-y-4">
                @csrf
                <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Nama kategori</span>
                    <input name="nama" value="{{ old('nama') }}" maxlength="100" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                    @error('nama')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Deskripsi <span class="font-normal text-amerta-muted">(opsional)</span></span>
                    <textarea name="deskripsi" rows="4" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <x-button type="submit" class="w-full">Simpan kategori</x-button>
            </form>
        </section>

        <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
            <div class="flex flex-col gap-4 border-b border-amerta-border px-5 py-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-lg font-bold text-amerta-navy">Daftar kategori</h2>
                    <p class="mt-1 text-sm text-amerta-muted">
                        @if ($search !== '')
                            {{ $kategori->total() }} kategori ditemukan untuk "{{ $search }}"
                        @else
                            {{ $kategori->total() }} kategori terdaftar
                        @endif
                        @if ($kategori->hasPages())
                            · Halaman {{ $kategori->currentPage() }} dari {{ $kategori->lastPage() }}
                        @endif
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.kategori.index') }}" class="flex flex-wrap items-center gap-2">
                    <label for="kategori-search" class="sr-only">Cari nama kategori</label>
                    <input
                        id="kategori-search"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nama kategori..."
                        class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10 sm:w-56"
                    >
                    <button type="submit" class="rounded-lg border border-amerta-border bg-white px-3.5 py-2 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">
                        Cari
                    </button>
                    @if ($search !== '')
                        <a href="{{ route('admin.kategori.index') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-amerta-muted transition hover:bg-amerta-surface hover:text-amerta-navy">
                            Hapus filter
                        </a>
                    @endif
                </form>
            </div>
            <div class="divide-y divide-amerta-border">
                @forelse ($kategori as $item)
                    <article class="p-4 sm:p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-amerta-navy">{{ $item->nama }}</h3>
                                <p class="mt-1 text-sm text-amerta-muted">{{ $item->deskripsi ?: 'Belum ada deskripsi.' }}</p>
                                <p class="mt-2 text-xs font-medium text-amerta-muted">{{ $item->produk_count }} produk</p>
                            </div>
                            <div class="flex items-center gap-3 text-sm font-semibold">
                                <details class="group">
                                    <summary class="cursor-pointer list-none text-amerta-primary hover:underline">Edit</summary>
                                    <form action="{{ route('admin.kategori.update', $item) }}" method="POST" class="mt-3 w-full min-w-64 space-y-3 rounded-lg border border-amerta-border bg-amerta-surface p-3 sm:min-w-80">
                                        @csrf
                                        @method('PUT')
                                        <input name="nama" value="{{ $item->nama }}" maxlength="100" required class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                                        <textarea name="deskripsi" rows="2" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">{{ $item->deskripsi }}</textarea>
                                        <x-button type="submit" class="!px-3 !py-2 !text-sm">Simpan</x-button>
                                    </form>
                                </details>
                                <form action="{{ route('admin.kategori.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="p-8 text-center">
                        @if ($search !== '')
                            <p class="text-sm font-medium text-amerta-navy">Tidak ada kategori yang cocok dengan "{{ $search }}".</p>
                            <p class="mt-1 text-xs text-amerta-muted">Coba kata kunci lain atau hapus filter untuk melihat semua kategori.</p>
                            <a href="{{ route('admin.kategori.index') }}" class="mt-4 inline-flex rounded-lg border border-amerta-border px-3.5 py-2 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">
                                Tampilkan semua kategori
                            </a>
                        @else
                            <p class="text-sm text-amerta-muted">Belum ada kategori.</p>
                        @endif
                    </div>
                @endforelse
            </div>
            @if ($kategori->hasPages())
                <div class="border-t border-amerta-border px-5 py-4">
                    {{ $kategori->links() }}
                </div>
            @endif
        </section>
    </div>
</x-admin-layout>
