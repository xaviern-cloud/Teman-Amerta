<x-admin-layout>
    <x-slot name="title">Batch Pre-order - TemanAmerta</x-slot>
    <x-slot name="header">Batch pre-order</x-slot>

    <x-admin-import-actions module="batch" label="Impor batch" />
    <x-admin-import-actions module="batch-produk" label="Impor produk dalam batch" />

    <div class="space-y-5">
        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-amerta-navy">Kelola periode pre-order</h1>
                <p class="mt-1 text-sm text-amerta-muted">Atur jadwal, daftar produk, kuota, dan ketersediaan tiap batch.</p>
            </div>
            <x-button href="{{ route('admin.batch.create') }}">Buat batch</x-button>
        </div>

        <section class="rounded-xl border border-amerta-border bg-white p-4 shadow-neo-sm">
            <form method="GET" action="{{ route('admin.batch.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <label class="flex-1 space-y-1 text-xs font-semibold text-amerta-muted">
                    <span>Cari batch</span>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Nama batch" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                </label>
                <div class="flex items-center gap-2">
                    <button type="submit" class="rounded-lg bg-amerta-primary px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-amerta-primary-hover">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('admin.batch.index') }}" class="rounded-lg border border-amerta-border px-4 py-2.5 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Reset</a>
                    @endif
                </div>
            </form>
        </section>

        <div class="grid gap-4 lg:grid-cols-2" data-stagger-grid>
            @forelse ($batchList as $batch)
                @php
                    $used = $batch->batchProduk->sum(fn ($item) => $item->itemPesanan->sum('jumlah'));
                    $capacity = $batch->batchProduk->sum('kuota');
                    $progress = $capacity > 0 ? min(100, (int) round(($used / $capacity) * 100)) : 0;
                @endphp
                <article class="interactive-card space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-amerta-border pb-4">
                        <div>
                            <span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-emerald-50 text-emerald-700' => $batch->status === 'ACTIVE',
                                'bg-amerta-surface text-amerta-muted' => $batch->status !== 'ACTIVE',
                            ])>{{ match ($batch->status) { 'ACTIVE' => 'Aktif', 'UPCOMING' => 'Akan datang', 'CLOSED' => 'Ditutup', default => $batch->status } }}</span>
                            <h2 class="mt-2 font-display text-lg font-bold text-amerta-navy">{{ $batch->nama }}</h2>
                        </div>
                        <span class="text-xs font-medium text-amerta-muted">{{ $batch->batch_produk_count }} produk</span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div class="rounded-lg bg-amerta-surface p-3">
                            <p class="text-xs text-amerta-muted">Mulai</p>
                            <p class="mt-1 font-semibold text-amerta-navy">{{ \Illuminate\Support\Carbon::parse($batch->tanggal_mulai)->format('d M Y') }}</p>
                        </div>
                        <div class="rounded-lg bg-amerta-surface p-3">
                            <p class="text-xs text-amerta-muted">Selesai</p>
                            <p class="mt-1 font-semibold text-amerta-navy">{{ \Illuminate\Support\Carbon::parse($batch->tanggal_selesai)->format('d M Y') }}</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between text-xs font-medium text-amerta-secondary-text">
                            <span>Pesanan tercatat</span>
                            <span>{{ $used }} dari {{ $capacity }} unit kuota</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-amerta-soft">
                            <div class="h-full rounded-full bg-amerta-primary transition-all" style="width: {{ $progress }}%"></div>
                        </div>
                    </div>

                    <div class="space-y-2 border-t border-amerta-border pt-3">
                        @forelse ($batch->batchProduk as $batchProduct)
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="min-w-0 truncate text-amerta-secondary-text">{{ $batchProduct->produk?->nama ?? 'Produk dihapus' }}</span>
                                <span class="shrink-0 text-xs text-amerta-muted">{{ $batchProduct->itemPesanan->sum('jumlah') }} / {{ $batchProduct->kuota }} · {{ $batchProduct->ketersediaan ? 'Tersedia' : 'Ditutup' }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-amerta-muted">Belum ada produk dalam batch ini.</p>
                        @endforelse
                    </div>

                    <div class="flex justify-end gap-4 border-t border-amerta-border pt-3 text-sm font-semibold">
                        <a href="{{ route('admin.batch.edit', $batch) }}" class="text-amerta-primary hover:underline">Edit</a>
                        <form action="{{ route('admin.batch.destroy', $batch) }}" method="POST" onsubmit="return confirm('Hapus batch ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-red-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-dashed border-amerta-border bg-amerta-surface p-10 text-center lg:col-span-2">
                    @if ($search !== '')
                        <h2 class="font-display text-lg font-bold text-amerta-navy">Batch tidak ditemukan</h2>
                        <p class="mt-2 text-sm text-amerta-muted">Tidak ada batch yang cocok dengan pencarian "{{ $search }}".</p>
                        <div class="mt-4">
                            <a href="{{ route('admin.batch.index') }}" class="inline-flex rounded-lg border border-amerta-border bg-white px-4 py-2 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Tampilkan semua batch</a>
                        </div>
                    @else
                        <h2 class="font-display text-lg font-bold text-amerta-navy">Belum ada batch pre-order</h2>
                        <p class="mt-2 text-sm text-amerta-muted">Buat batch untuk menentukan periode dan kuota produk.</p>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($batchList->hasPages())
            <div>{{ $batchList->links() }}</div>
        @endif
    </div>
</x-admin-layout>
