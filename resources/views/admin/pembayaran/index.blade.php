<x-admin-layout>
    <x-slot name="title">Verifikasi Pembayaran - TemanAmerta</x-slot>
    <x-slot name="header">Verifikasi pembayaran</x-slot>

    <div class="space-y-6">
        <section class="rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-amerta-navy">Metode & tujuan pembayaran</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Perubahan langsung diterapkan pada halaman checkout dan instruksi pembayaran pelanggan.</p>
                </div>
                @if ($activeDestination)
                    <span class="rounded-full bg-amerta-surface px-3 py-1 text-xs font-semibold text-amerta-navy">
                        Aktif: {{ $activeDestination['bank'] }} · {{ $activeDestination['account'] }}
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.pembayaran.method.update') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')
                <div>
                    <label for="payment-bank" class="block text-sm font-semibold text-amerta-navy">Bank / Metode Pembayaran</label>
                    <input id="payment-bank" type="text" name="bank" required maxlength="100"
                        value="{{ old('bank', $paymentSetting?->bank ?? $activeDestination['bank'] ?? '') }}"
                        placeholder="Contoh: Bank Mandiri / BCA / QRIS" class="account-input">
                    @error('bank')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="payment-account" class="block text-sm font-semibold text-amerta-navy">Nomor Rekening / Tujuan</label>
                    <input id="payment-account" type="text" name="account" required maxlength="100"
                        value="{{ old('account', $paymentSetting?->account ?? $activeDestination['account'] ?? '') }}"
                        placeholder="Contoh: 1400012345678" class="account-input">
                    @error('account')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="payment-recipient" class="block text-sm font-semibold text-amerta-navy">Nama Penerima</label>
                    <input id="payment-recipient" type="text" name="recipient" required maxlength="150"
                        value="{{ old('recipient', $paymentSetting?->recipient ?? $activeDestination['recipient'] ?? '') }}"
                        placeholder="Contoh: Panitia TemanAmerta UNAIR" class="account-input">
                    @error('recipient')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="payment-instructions" class="block text-sm font-semibold text-amerta-navy">Catatan Tambahan (Opsional)</label>
                    <input id="payment-instructions" type="text" name="instructions" maxlength="1000"
                        value="{{ old('instructions', $paymentSetting?->instructions ?? '') }}"
                        placeholder="Contoh: Cantumkan kode pesanan pada berita transfer" class="account-input">
                    @error('instructions')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="payment-gateway-mode" class="block text-sm font-semibold text-amerta-navy">Mode Pembayaran Pelanggan</label>
                    <select id="payment-gateway-mode" name="gateway_mode" class="account-input">
                        @php($currentMode = old('gateway_mode', $paymentSetting?->gateway_mode ?? 'hybrid'))
                        <option value="hybrid" @selected($currentMode === 'hybrid')>Hybrid (Midtrans + Transfer Manual)</option>
                        <option value="midtrans" @selected($currentMode === 'midtrans')>Midtrans Snap Saja</option>
                        <option value="manual" @selected($currentMode === 'manual')>Transfer Manual Saja</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <p class="rounded-lg bg-amerta-surface px-3 py-2 text-xs text-amerta-secondary-text">
                        Status Midtrans:
                        @if (\App\Services\MidtransService::isConfigured())
                            <strong class="text-emerald-700">Terkonfigurasi ({{ config('payment.midtrans.is_production') ? 'Production' : 'Sandbox' }})</strong>
                        @else
                            <strong class="text-amber-700">Kunci .env belum diisi</strong>
                        @endif
                    </p>
                </div>
                <div class="sm:col-span-2 flex justify-end">
                    <x-button type="submit">Simpan metode pembayaran</x-button>
                </div>
            </form>
        </section>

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
