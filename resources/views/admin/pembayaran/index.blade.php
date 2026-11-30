<x-admin-layout>
    <x-slot name="title">Verifikasi Pembayaran - TemanAmerta</x-slot>
    <x-slot name="header">Verifikasi pembayaran</x-slot>

    <div class="space-y-5">
        <div>
            <h1 class="font-display text-2xl font-bold text-amerta-navy">Pembayaran menunggu verifikasi</h1>
            <p class="mt-1 text-sm text-amerta-muted">Periksa jumlah pembayaran dan bukti unggahan sebelum memproses pesanan.</p>
        </div>

        <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                        <tr><th class="px-5 py-3 font-semibold">Pesanan</th><th class="px-5 py-3 font-semibold">Pemesan</th><th class="px-5 py-3 font-semibold">Nominal</th><th class="px-5 py-3 font-semibold">Diunggah</th><th class="px-5 py-3 font-semibold">Bukti</th><th class="px-5 py-3 text-right font-semibold">Tindakan</th></tr>
                    </thead>
                    <tbody class="divide-y divide-amerta-border">
                        @forelse ($payments as $payment)
                            <tr>
                                <td class="px-5 py-4"><a href="{{ route('admin.pesanan.show', $payment->pesanan) }}" class="font-semibold text-amerta-primary hover:underline">{{ $payment->pesanan?->kode_pesanan }}</a><p class="mt-1 text-xs text-amerta-muted">{{ $payment->jenis_pembayaran }}</p></td>
                                <td class="px-5 py-4"><p class="font-medium text-amerta-navy">{{ $payment->pesanan?->pengguna?->nama }}</p><p class="text-xs text-amerta-muted">{{ $payment->pesanan?->pengguna?->email }}</p></td>
                                <td class="px-5 py-4 font-semibold text-amerta-navy">Rp {{ number_format((float) $payment->nominal_pembayaran, 0, ',', '.') }}</td>
                                <td class="px-5 py-4 text-amerta-secondary-text">{{ $payment->diunggah_pada ? \Illuminate\Support\Carbon::parse($payment->diunggah_pada)->format('d M Y, H:i') : '—' }}</td>
                                <td class="px-5 py-4"><a href="{{ route('admin.pembayaran.bukti', $payment) }}" class="font-semibold text-amerta-primary hover:underline">Unduh bukti</a></td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('admin.pesanan.show', $payment->pesanan) }}" class="font-semibold text-amerta-navy hover:underline">Tinjau</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-amerta-muted">Tidak ada pembayaran yang menunggu verifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())<div class="border-t border-amerta-border px-5 py-3">{{ $payments->links() }}</div>@endif
        </section>
    </div>
</x-admin-layout>
