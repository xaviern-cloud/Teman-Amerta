@php
    $remaining = $pesanan->batas_pembayaran
        ? max(0, $pesanan->batas_pembayaran->getTimestamp() - now()->getTimestamp())
        : 0;
    $destination = \App\Services\PaymentReservation::destination() ?? $pesanan->tujuan_pembayaran;
    $gatewayMode = $destination['gateway_mode'] ?? 'hybrid';
    $midtransReady = \App\Services\MidtransService::isConfigured();
    $midtransMismatch = \App\Services\MidtransService::environmentMismatch();
    $showMidtrans = ($midtransReady || $midtransMismatch !== null) && in_array($gatewayMode, ['hybrid', 'midtrans'], true);
    $showManual = in_array($gatewayMode, ['hybrid', 'manual'], true) || (! $midtransReady && $midtransMismatch === null);
    $latestMidtrans = $pesanan->pembayaran
        ->where('metode_pembayaran', 'midtrans')
        ->where('status', 'MENUNGGU PEMBAYARAN')
        ->sortByDesc('id_pembayaran')
        ->first();
@endphp
<section
    x-data="{
        expired: {{ $remaining === 0 ? 'true' : 'false' }},
        secondsLeft: {{ $remaining }},
        snapBusy: false,
        snapMessage: '',
        snapError: '',
        formatTime(sec) {
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        },
        openSnap(token) {
            if (this.snapBusy || this.expired) return;
            if (!window.snap) {
                this.snapError = 'Jendela Midtrans Snap belum siap. Muat ulang halaman atau gunakan tautan pembayaran langsung.';
                return;
            }
            this.snapBusy = true;
            this.snapError = '';
            this.snapMessage = 'Membuka jendela pembayaran Midtrans...';
            window.snap.pay(token, {
                onSuccess: () => {
                    this.snapMessage = 'Pembayaran diterima. Memverifikasi status ke Midtrans...';
                    this.$refs.refreshForm?.submit();
                },
                onPending: () => {
                    this.snapMessage = 'Menunggu penyelesaian pembayaran. Menyinkronkan status...';
                    this.$refs.refreshForm?.submit();
                },
                onError: () => {
                    this.snapBusy = false;
                    this.snapError = 'Terjadi kendala pada proses pembayaran Midtrans. Silakan coba lagi atau periksa status.';
                },
                onClose: () => {
                    this.snapBusy = false;
                    this.snapMessage = 'Jendela pembayaran ditutup. Kamu dapat melanjutkan pembayaran kapan saja sebelum batas waktu.';
                }
            });
        }
    }"
    x-init="
        if (secondsLeft > 0) {
            const timer = setInterval(() => {
                if (secondsLeft > 1) {
                    secondsLeft--;
                } else {
                    secondsLeft = 0;
                    expired = true;
                    clearInterval(timer);
                }
            }, 1000);
        }
    "
    class="grid gap-6 rounded-xl border-2 border-amerta-navy bg-amerta-surface p-5 shadow-[4px_4px_0_#153373] sm:p-6 md:grid-cols-2">

    <div x-show="expired" @if ($remaining > 0) style="display:none" @endif role="status" class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 md:col-span-2">
        <strong>Waktu pembayaran habis.</strong> Jangan transfer untuk pesanan ini. Jika sudah membayar, klik segarkan status atau hubungi panitia dengan kode pesanan <strong>{{ $pesanan->kode_pesanan }}</strong>.
    </div>

    @if ($remaining > 0)
    <div x-show="!expired" class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-display text-xl font-bold text-amerta-navy">Selesaikan pembayaran</h2>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-amerta-navy bg-[#ffe259] px-3 py-1 text-xs font-extrabold text-amerta-navy">
                <span>Sisa waktu</span>
                <span x-text="formatTime(secondsLeft)" class="tabular-nums"></span>
            </span>
        </div>

        @if (!empty($destination['demo']) && $showManual)
            <p class="rounded-lg border border-amerta-border bg-white p-3 text-sm font-semibold text-amerta-primary">Simulasi lokal. Jangan transfer uang. Gunakan gambar contoh sebagai bukti.</p>
        @endif

        <dl class="space-y-3 rounded-lg border border-amerta-border bg-white p-4 text-sm">
            <div class="flex items-center justify-between gap-2">
                <dt class="text-amerta-muted">Kode pesanan</dt>
                <dd class="flex items-center gap-2 font-mono font-bold text-amerta-navy">
                    <span>{{ $pesanan->kode_pesanan }}</span>
                    <button type="button" x-motion-copy="'{{ $pesanan->kode_pesanan }}'" class="motion-expand-btn rounded-md border border-amerta-border bg-amerta-surface px-2 py-1 font-sans text-xs font-semibold text-amerta-navy hover:border-amerta-primary" aria-label="Salin kode pesanan">
                        <span class="motion-icon-morph">
                            <svg class="morph-state-a h-3.5 w-3.5" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                            <svg class="morph-state-b h-3.5 w-3.5 text-emerald-600" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <span class="motion-expand-label">Salin</span>
                    </button>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-2">
                <dt class="text-amerta-muted">Status tagihan</dt>
                <dd><span class="rounded-full bg-amerta-soft px-2.5 py-0.5 text-xs font-bold text-amerta-primary">{{ $pesanan->status }}</span></dd>
            </div>
            <div class="border-t border-amerta-border pt-2">
                <dt class="text-amerta-muted">Total pembayaran</dt>
                <dd class="text-2xl font-extrabold text-amerta-navy">Rp {{ number_format($pesanan->total_pembayaran, 0, ',', '.') }}</dd>
            </div>
            @if ($showManual)
                <div class="border-t border-amerta-border pt-2">
                    <dt class="text-amerta-muted">Bank / Metode dan nomor tujuan</dt>
                    <dd class="font-semibold text-amerta-navy">{{ $destination['bank'] }} · {{ $destination['account'] }}</dd>
                </div>
                <div>
                    <dt class="text-amerta-muted">Nama penerima</dt>
                    <dd class="text-amerta-navy">{{ $destination['recipient'] }}</dd>
                </div>
                @if (!empty($destination['instructions']))
                    <div>
                        <dt class="text-amerta-muted">Catatan pembayaran</dt>
                        <dd class="text-amerta-secondary-text">{{ $destination['instructions'] }}</dd>
                    </div>
                @endif
            @endif
            <div class="border-t border-amerta-border pt-2">
                <dt class="text-amerta-muted">Batas pembayaran</dt>
                <dd class="font-semibold text-amerta-navy">{{ $pesanan->batas_pembayaran->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd>
            </div>
        </dl>

        <p class="text-xs leading-relaxed text-amerta-muted">
            Bantuan: Simpan kode pesanan <strong>{{ $pesanan->kode_pesanan }}</strong>. Pembayaran otomatis via Midtrans akan terverifikasi tanpa perlu mengunggah bukti transfer.
        </p>
    </div>

    <div x-show="!expired" class="space-y-4 self-start">
        @if ($showMidtrans)
            <div class="space-y-3 rounded-xl border-2 border-amerta-navy bg-white p-4 shadow-[3px_3px_0_#153373]">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-extrabold text-amerta-navy">Bayar Otomatis via Midtrans</p>
                        <p class="mt-0.5 text-xs text-amerta-muted">Prioritas QRIS dinamis. Mendukung QRIS, Virtual Account, &amp; E-Wallet (verifikasi otomatis).</p>
                    </div>
                    <span class="rounded-md bg-[#ffe259] px-2 py-0.5 text-[11px] font-extrabold text-amerta-navy">QRIS</span>
                </div>

                @if ($midtransMismatch)
                    <div class="rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-700" role="alert">{{ $midtransMismatch }}</div>
                @endif

                @error('midtrans')
                    <div class="rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-700" role="alert">{{ $message }}</div>
                @enderror

                <p x-show="snapMessage" x-text="snapMessage" style="display:none" class="rounded-lg bg-amerta-soft p-2.5 text-xs font-medium text-amerta-navy" role="status"></p>
                <p x-show="snapError" x-text="snapError" style="display:none" class="rounded-lg bg-red-50 p-2.5 text-xs font-semibold text-red-700" role="alert"></p>

                @if ($latestMidtrans?->snap_token)
                    <div class="rounded-lg bg-amerta-surface p-3 text-xs text-amerta-secondary-text">
                        <p>ID Tagihan: <strong class="font-mono text-amerta-navy">{{ $latestMidtrans->gateway_order_id }}</strong></p>
                        <p class="mt-0.5">Status Gateway: <strong class="uppercase text-amerta-primary">{{ $latestMidtrans->gateway_status ?? 'pending' }}</strong></p>
                    </div>

                    <x-button type="button" id="midtrans-pay-btn" class="w-full" x-bind:disabled="snapBusy" x-on:click="openSnap('{{ $latestMidtrans->snap_token }}')">
                        <span x-show="!snapBusy">Lanjutkan Pembayaran Midtrans</span>
                        <span x-show="snapBusy" style="display:none">Memproses Midtrans...</span>
                    </x-button>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <form x-ref="refreshForm" action="{{ route('orders.payment.midtrans.refresh', $pesanan) }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-amerta-navy underline underline-offset-2 hover:text-amerta-primary">Refresh Status Pembayaran</button>
                        </form>
                        @if ($latestMidtrans->gateway_redirect_url)
                            <a href="{{ $latestMidtrans->gateway_redirect_url }}" target="_blank" rel="noopener" class="text-xs font-semibold text-amerta-primary hover:underline">Buka halaman Midtrans &rarr;</a>
                        @endif
                    </div>

                    <script src="{{ \App\Services\MidtransService::snapJsUrl() }}" data-client-key="{{ config('payment.midtrans.client_key') }}"></script>
                @else
                    <form action="{{ route('orders.payment.midtrans', $pesanan) }}" method="POST" class="space-y-3">
                        @csrf
                        <label class="block text-xs font-semibold text-amerta-navy">
                            <span>Pilih saluran pembayaran</span>
                            <select name="channel" class="account-input mt-1 text-sm">
                                <option value="qris">QRIS Dinamis (Direkomendasikan)</option>
                                <option value="all">Semua Metode (QRIS, Virtual Account, E-Wallet)</option>
                            </select>
                        </label>
                        <x-button type="submit" class="w-full">Bayar via Midtrans (QRIS / VA)</x-button>
                    </form>
                @endif
            </div>
        @endif

        @if ($showManual)
            <form action="{{ route('orders.payment.resubmit', $pesanan) }}" method="POST" enctype="multipart/form-data" class="space-y-3 rounded-xl border border-amerta-border bg-white p-4">
                @csrf
                <label class="block text-sm font-semibold text-amerta-navy" for="payment-proof">Unggah bukti pembayaran manual</label>
                <input id="payment-proof" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required class="block w-full text-sm">
                @error('payment_proof')<p class="text-xs font-medium text-red-600" role="alert">{{ $message }}</p>@enderror
                <p class="text-xs text-amerta-muted">JPG, PNG, atau WebP hingga 5 MB. Diverifikasi manual oleh admin.</p>
                <x-button type="submit" variant="{{ $showMidtrans ? 'secondary' : 'primary' }}" class="w-full">Kirim bukti pembayaran</x-button>
            </form>
        @endif
    </div>
    @endif
</section>
