<x-admin-layout>
    <x-slot name="title">Rekap Per Batch - TemanAmerta</x-slot>
    <x-slot name="header">Rekap penjualan per batch</x-slot>

    <div class="space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <a href="{{ route('admin.pesanan.index') }}" class="text-sm font-semibold text-amerta-muted hover:text-amerta-primary">← Kembali ke daftar pesanan</a>
                <h1 class="mt-2 font-display text-2xl font-bold text-amerta-navy">Rekap nilai pesanan berbayar aktif per batch</h1>
                <p class="mt-1 text-sm text-amerta-muted">
                    Dihitung dari snapshot detail transaksi (<code class="rounded bg-amerta-surface px-1.5 py-0.5 text-xs">item_pesanan.subtotal</code>) untuk status:
                    {{ implode(', ', $includedStatuses) }}. Pesanan batal, kedaluwarsa, ditolak, maupun belum terverifikasi dikecualikan.
                </p>
            </div>
            <a href="{{ route('admin.pesanan.export') }}" class="rounded-lg border border-amerta-border bg-white px-4 py-2.5 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Unduh CSV pesanan</a>
        </div>

        <section class="grid gap-4 sm:grid-cols-3">
            <article class="rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Batch dengan transaksi</p>
                <p class="mt-2 font-display text-2xl font-bold text-amerta-navy">{{ $summary['total_batch'] }}</p>
            </article>
            <article class="rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Total unit terjual</p>
                <p class="mt-2 font-display text-2xl font-bold text-amerta-navy">{{ number_format($summary['total_unit'], 0, ',', '.') }} unit</p>
            </article>
            <article class="rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Total omzet berbayar aktif</p>
                <p class="mt-2 font-display text-2xl font-bold text-amerta-primary">Rp {{ number_format($summary['total_subtotal'], 0, ',', '.') }}</p>
            </article>
        </section>

        <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Batch</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 text-right font-semibold">Pesanan unik</th>
                            <th class="px-5 py-3 text-right font-semibold">Total unit</th>
                            <th class="px-5 py-3 text-right font-semibold">Total nilai (snapshot)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amerta-border">
                        @forelse ($batchRecap as $row)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-amerta-navy">{{ $row->nama }}</p>
                                    <p class="mt-1 text-xs text-amerta-muted">
                                        {{ \Illuminate\Support\Carbon::parse($row->tanggal_mulai)->format('d M Y') }} –
                                        {{ \Illuminate\Support\Carbon::parse($row->tanggal_selesai)->format('d M Y') }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $row->status === 'ACTIVE',
                                        'bg-amerta-surface text-amerta-muted' => $row->status !== 'ACTIVE',
                                    ])>{{ match ($row->status) { 'ACTIVE' => 'Aktif', 'UPCOMING' => 'Akan datang', 'CLOSED' => 'Ditutup', default => $row->status } }}</span>
                                </td>
                                <td class="px-5 py-4 text-right text-amerta-secondary-text">{{ (int) $row->total_pesanan }}</td>
                                <td class="px-5 py-4 text-right font-semibold text-amerta-navy">{{ number_format((int) $row->total_unit, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-right font-semibold text-amerta-navy">Rp {{ number_format((float) $row->total_subtotal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-amerta-muted">
                                    Belum ada pesanan berbayar aktif untuk direkap per batch.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-admin-layout>
