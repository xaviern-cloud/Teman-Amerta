<x-admin-layout>
    <x-slot name="title">Verifikasi &amp; Monitoring Pembayaran - TemanAmerta</x-slot>
    <x-slot name="header">Pembayaran &amp; rekonsiliasi</x-slot>

    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif
        @if ($reconciliationCount > 0)
            <div class="rounded-xl border-2 border-amber-400 bg-amber-50 p-4 text-sm text-amber-900" role="alert">
                <strong>{{ $reconciliationCount }} transaksi membutuhkan rekonsiliasi manual</strong> (late payment, mismatch nominal, atau gagal sinkronisasi API). Gunakan filter <em>Butuh Rekonsiliasi</em> di bawah.
            </div>
        @endif

        <section class="rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-amerta-navy">Metode &amp; tujuan pembayaran</h2>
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
                        @if ($mismatch = \App\Services\MidtransService::environmentMismatch())
                            <strong class="text-red-700">{{ $mismatch }}</strong>
                        @elseif (\App\Services\MidtransService::isConfigured())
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
            <h1 class="font-display text-2xl font-bold text-amerta-navy">Pembayaran manual menunggu verifikasi</h1>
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
                            <tr><td colspan="6" class="px-5 py-10 text-center text-amerta-muted">Tidak ada pembayaran manual yang menunggu verifikasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())<div class="border-t border-amerta-border px-5 py-3">{{ $payments->links() }}</div>@endif
        </section>

        <section class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Monitoring &amp; Rekonsiliasi Transaksi</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Pantau seluruh transaksi Transfer Manual dan Midtrans, lalu sinkronkan status langsung dengan Midtrans API.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.pembayaran.index') }}" class="grid gap-3 rounded-xl border border-amerta-border bg-white p-4 shadow-neo-sm sm:grid-cols-4">
                <label class="text-xs font-semibold text-amerta-muted">
                    <span>Provider</span>
                    <select name="provider" class="account-input mt-1 text-sm">
                        <option value="all" @selected($provider === 'all')>Semua Provider</option>
                        <option value="midtrans" @selected($provider === 'midtrans')>Midtrans</option>
                        <option value="manual" @selected($provider === 'manual')>Transfer Manual</option>
                    </select>
                </label>
                <label class="text-xs font-semibold text-amerta-muted">
                    <span>Status Transaksi</span>
                    <select name="status" class="account-input mt-1 text-sm">
                        <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                        <option value="pending" @selected($statusFilter === 'pending')>Pending / Menunggu</option>
                        <option value="verified" @selected($statusFilter === 'verified')>Berhasil (Terverifikasi)</option>
                        <option value="rejected" @selected($statusFilter === 'rejected')>Gagal / Ditolak</option>
                        <option value="expired" @selected($statusFilter === 'expired')>Expired / Kedaluwarsa</option>
                        <option value="refund" @selected($statusFilter === 'refund')>Refund</option>
                        <option value="reconciliation" @selected($statusFilter === 'reconciliation')>Butuh Rekonsiliasi ({{ $reconciliationCount }})</option>
                    </select>
                </label>
                <label class="text-xs font-semibold text-amerta-muted">
                    <span>Cari</span>
                    <input type="search" name="q" value="{{ $search }}" placeholder="Kode pesanan / Gateway ID / Nama" class="account-input mt-1 text-sm">
                </label>
                <div class="flex items-end gap-2">
                    <x-button type="submit" class="w-full">Filter</x-button>
                    @if ($provider !== 'all' || $statusFilter !== 'all' || $search !== '')
                        <a href="{{ route('admin.pembayaran.index') }}" class="rounded-lg border border-amerta-border px-3 py-2.5 text-sm font-semibold text-amerta-navy hover:bg-amerta-surface">Reset</a>
                    @endif
                </div>
            </form>

            <div class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1150px] text-left text-xs sm:text-sm">
                        <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Pesanan &amp; Customer</th>
                                <th class="px-4 py-3 font-semibold">Provider &amp; Metode</th>
                                <th class="px-4 py-3 font-semibold">Gateway ID</th>
                                <th class="px-4 py-3 font-semibold">Nominal</th>
                                <th class="px-4 py-3 font-semibold">Status Internal</th>
                                <th class="px-4 py-3 font-semibold">Status Midtrans</th>
                                <th class="px-4 py-3 font-semibold">Waktu &amp; Sync</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amerta-border">
                            @forelse ($monitoredPayments as $item)
                                <tr @class(['bg-amber-50/60' => $item->needs_reconciliation])>
                                    <td class="px-4 py-3">
                                        @if ($item->pesanan)
                                            <a href="{{ route('admin.pesanan.show', $item->pesanan) }}" class="font-bold text-amerta-primary hover:underline">{{ $item->pesanan->kode_pesanan }}</a>
                                        @endif
                                        <p class="font-medium text-amerta-navy">{{ $item->pesanan?->pengguna?->nama ?? '—' }}</p>
                                        <p class="text-xs text-amerta-muted">Pesanan: {{ $item->pesanan?->status ?? '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full bg-amerta-surface px-2.5 py-0.5 text-xs font-bold uppercase text-amerta-navy">{{ $item->metode_pembayaran ?? 'manual' }}</span>
                                        <p class="mt-1 text-xs text-amerta-muted">{{ $item->payment_method ?? '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs">
                                        <p class="text-amerta-navy">{{ $item->gateway_order_id ?? '—' }}</p>
                                        @if ($item->gateway_transaction_id)
                                            <p class="mt-0.5 text-[11px] text-amerta-muted">TX: {{ $item->gateway_transaction_id }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-semibold text-amerta-navy">Rp {{ number_format((float) $item->nominal_pembayaran, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold',
                                            'bg-emerald-100 text-emerald-800' => $item->status === 'TERVERIFIKASI',
                                            'bg-red-100 text-red-800' => $item->status === 'DITOLAK',
                                            'bg-amerta-soft text-amerta-primary' => ! in_array($item->status, ['TERVERIFIKASI', 'DITOLAK'], true),
                                        ])>{{ $item->status }}</span>
                                        @if ($item->needs_reconciliation)
                                            <p class="mt-1 text-xs font-bold text-amber-800">Butuh Rekonsiliasi</p>
                                            <p class="text-[11px] text-amber-900">{{ $item->reconciliation_note }}</p>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs font-semibold uppercase text-amerta-secondary-text">
                                        {{ $item->gateway_status ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-xs text-amerta-muted">
                                        <p>Bayar: {{ $item->paid_at ? $item->paid_at->timezone('Asia/Jakarta')->format('d/m H:i') : '—' }}</p>
                                        <p>Batas: {{ $item->pesanan?->batas_pembayaran ? $item->pesanan->batas_pembayaran->timezone('Asia/Jakarta')->format('d/m H:i') : '—' }}</p>
                                        <p>Sync: {{ $item->last_synced_at ? $item->last_synced_at->timezone('Asia/Jakarta')->format('d/m H:i') : '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-right space-y-1.5">
                                        @if ($item->metode_pembayaran === 'midtrans' && $item->gateway_order_id)
                                            <form method="POST" action="{{ route('admin.pembayaran.sync', $item) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-amerta-navy bg-white px-2.5 py-1 text-xs font-bold text-amerta-navy hover:bg-[#ffe259]">Sync Midtrans</button>
                                            </form>
                                        @endif
                                        @if ($item->needs_reconciliation)
                                            <details class="text-left">
                                                <summary class="cursor-pointer text-xs font-bold text-amerta-primary hover:underline">Selesaikan</summary>
                                                <form method="POST" action="{{ route('admin.pembayaran.reconcile', $item) }}" class="mt-2 space-y-2 rounded-lg border border-amerta-border bg-white p-2">
                                                    @csrf
                                                    <input type="text" name="reconciliation_note" required minlength="5" placeholder="Catatan penyelesaian..." class="w-44 rounded border border-amerta-border px-2 py-1 text-xs">
                                                    <button type="submit" class="w-full rounded bg-amerta-primary px-2 py-1 text-xs font-bold text-white">Tandai Selesai</button>
                                                </form>
                                            </details>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-4 py-10 text-center text-amerta-muted">Belum ada data transaksi yang cocok dengan filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($monitoredPayments->hasPages())<div class="border-t border-amerta-border px-5 py-3">{{ $monitoredPayments->links() }}</div>@endif
            </div>
        </section>
    </div>
</x-admin-layout>
