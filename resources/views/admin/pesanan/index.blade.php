<x-admin-layout>
    <x-slot name="title">Pesanan - TemanAmerta</x-slot>
    <x-slot name="header">Kelola pesanan</x-slot>

    <div class="space-y-5">
        @if (session('success'))<div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ session('error') }}</div>@endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-amerta-navy">Semua pesanan</h1>
                <p class="mt-1 text-sm text-amerta-muted">Cari pesanan, tinjau status, dan lanjutkan pemenuhan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.pesanan.rekap') }}" class="rounded-lg border border-amerta-border bg-white px-4 py-2.5 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Rekap per batch</a>
                <a href="{{ route('admin.pesanan.export', request()->query()) }}" class="rounded-lg border border-amerta-border bg-white px-4 py-2.5 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Unduh CSV</a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.pesanan.index') }}" class="grid gap-3 rounded-xl border border-amerta-border bg-white p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto]">
            <input type="search" name="q" value="{{ $search }}" placeholder="Kode pesanan, nama, atau email" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
            <select name="status" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                <option value="">Semua status</option>
                @foreach ($statusOptions as $option)<option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>@endforeach
            </select>
            <button class="rounded-lg bg-amerta-primary px-4 py-2.5 text-sm font-semibold text-white hover:bg-amerta-hover">Terapkan</button>
        </form>

        <form method="POST" action="{{ route('admin.pesanan.bulk-download') }}" class="grid gap-3 rounded-xl border border-amerta-border bg-amerta-surface p-4 sm:grid-cols-4 sm:items-end">
            @csrf
            <label class="text-xs font-semibold text-amerta-muted">
                <span>Batch (Bulk ZIP Produksi)</span>
                <select name="id_batch" class="account-input mt-1 text-sm">
                    <option value="">Semua batch</option>
                    @foreach ($batches ?? [] as $batch)
                        <option value="{{ $batch->id_batch }}">{{ $batch->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-semibold text-amerta-muted">
                <span>Produk</span>
                <select name="id_produk" class="account-input mt-1 text-sm">
                    <option value="">Semua produk</option>
                    @foreach ($products ?? [] as $product)
                        <option value="{{ $product->id_produk }}">{{ $product->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-semibold text-amerta-muted">
                <span>Status Pesanan</span>
                <select name="status" class="account-input mt-1 text-sm">
                    <option value="">Siap Produksi (Diproses / Siap / Selesai)</option>
                    @foreach ($statusOptions as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
                </select>
            </label>
            <x-button type="submit" variant="secondary">Unduh ZIP Produksi</x-button>
        </form>

        <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[860px] text-left text-sm">
                    <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                        <tr><th class="px-5 py-3 font-semibold">Pesanan</th><th class="px-5 py-3 font-semibold">Pemesan</th><th class="px-5 py-3 font-semibold">Total</th><th class="px-5 py-3 font-semibold">Pembayaran</th><th class="px-5 py-3 font-semibold">Status</th><th class="px-5 py-3 text-right font-semibold">Detail</th></tr>
                    </thead>
                    <tbody class="divide-y divide-amerta-border">
                        @forelse ($orders as $order)
                            <tr>
                                <td class="px-5 py-4"><a href="{{ route('admin.pesanan.show', $order) }}" class="font-semibold text-amerta-primary hover:underline">{{ $order->kode_pesanan }}</a><p class="mt-1 text-xs text-amerta-muted">{{ \Illuminate\Support\Carbon::parse($order->tanggal_pesanan)->format('d M Y, H:i') }} · {{ $order->item_pesanan_count }} baris</p></td>
                                <td class="px-5 py-4"><p class="font-medium text-amerta-navy">{{ $order->pengguna?->nama ?? 'Pengguna dihapus' }}</p><p class="text-xs text-amerta-muted">{{ $order->pengguna?->email }}</p></td>
                                <td class="px-5 py-4 font-semibold text-amerta-navy">Rp {{ number_format((float) $order->total_pembayaran, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-amerta-secondary-text">{{ $order->pembayaran->first()?->status ?? 'Belum ada' }} @if ($order->status_refund)<p class="text-xs text-amerta-primary">Pengembalian · {{ $order->status_refund }}</p>@endif</td>
                                <td class="px-5 py-4"><span class="inline-flex rounded-full bg-amerta-surface px-2.5 py-1 text-xs font-semibold text-amerta-navy">{{ $order->status }}</span></td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('admin.pesanan.show', $order) }}" class="font-semibold text-amerta-primary hover:underline">Lihat detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-amerta-muted">Belum ada pesanan yang cocok dengan filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($orders->hasPages())<div class="border-t border-amerta-border px-5 py-3">{{ $orders->links() }}</div>@endif
        </section>
    </div>
</x-admin-layout>
