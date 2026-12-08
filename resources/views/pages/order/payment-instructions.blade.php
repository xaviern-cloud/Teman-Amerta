@php
    $remaining = $pesanan->batas_pembayaran
        ? max(0, $pesanan->batas_pembayaran->getTimestamp() - now()->getTimestamp())
        : 0;
    $destination = \App\Services\PaymentReservation::destination() ?? $pesanan->tujuan_pembayaran;
    $gatewayMode = $destination['gateway_mode'] ?? 'hybrid';
    $midtransReady = \App\Services\MidtransService::isConfigured();
    $showMidtrans = $midtransReady && in_array($gatewayMode, ['hybrid', 'midtrans'], true);
    $showManual = in_array($gatewayMode, ['hybrid', 'manual'], true) || ! $midtransReady;
    $latestMidtrans = $pesanan->pembayaran
        ->where('metode_pembayaran', 'midtrans')
        ->where('status', 'MENUNGGU PEMBAYARAN')
        ->first();
@endphp
<section x-data="{ expired: {{ $remaining === 0 ? 'true' : 'false' }} }"
    x-init="setTimeout(() => expired = true, {{ $remaining }} * 1000)"
    class="grid gap-6 rounded-xl border border-amerta-border bg-amerta-surface p-5 sm:p-6 md:grid-cols-2">
    <p x-show="expired" @if ($remaining > 0) style="display:none" @endif role="status" class="md:col-span-2">
        Waktu pembayaran habis. Jangan transfer untuk pesanan ini. Jika sudah membayar, hubungi panitia dengan kode pesananmu.
    </p>
    @if ($remaining > 0)
    <div x-show="!expired" class="space-y-4">
        <h2 class="font-display text-xl font-bold">Selesaikan pembayaran</h2>
        @if (!empty($destination['demo']) && $showManual)
            <p class="rounded-lg bg-white p-3 text-sm font-semibold text-amerta-primary">Simulasi lokal. Jangan transfer uang. Gunakan gambar contoh sebagai bukti.</p>
        @endif
        <dl class="space-y-3 text-sm">
            <div><dt class="text-amerta-muted">Total pembayaran</dt><dd class="text-2xl font-bold">Rp {{ number_format($pesanan->total_pembayaran, 0, ',', '.') }}</dd></div>
            @if ($showManual)
                <div><dt class="text-amerta-muted">Bank / Metode dan nomor tujuan</dt><dd class="font-semibold">{{ $destination['bank'] }} · {{ $destination['account'] }}</dd></div>
                <div><dt class="text-amerta-muted">Nama penerima</dt><dd>{{ $destination['recipient'] }}</dd></div>
                @if (!empty($destination['instructions']))
                    <div><dt class="text-amerta-muted">Catatan pembayaran</dt><dd>{{ $destination['instructions'] }}</dd></div>
                @endif
            @endif
            <div><dt class="text-amerta-muted">Batas unggah bukti / pembayaran</dt><dd class="font-semibold">{{ $pesanan->batas_pembayaran->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
        </dl>
    </div>

    <div x-show="!expired" class="space-y-4 self-end">
        @if ($showMidtrans)
            <div class="space-y-3 rounded-lg border border-amerta-border bg-white p-4">
                <div>
                    <p class="text-sm font-bold text-amerta-navy">Bayar Otomatis via Midtrans</p>
                    <p class="mt-0.5 text-xs text-amerta-muted">Mendukung QRIS, Virtual Account, dan E-Wallet (verifikasi otomatis).</p>
                </div>
                @if ($latestMidtrans?->snap_token)
                    <x-button type="button" id="midtrans-pay-btn" class="w-full" onclick="window.snap && window.snap.pay('{{ $latestMidtrans->snap_token }}', { onSuccess: () => window.location.reload(), onPending: () => window.location.reload(), onError: () => window.location.reload() })">
                        Lanjutkan Pembayaran Midtrans
                    </x-button>
                    @if ($latestMidtrans->gateway_redirect_url)
                        <a href="{{ $latestMidtrans->gateway_redirect_url }}" target="_blank" rel="noopener" class="block text-center text-xs font-semibold text-amerta-primary hover:underline">Buka halaman pembayaran Midtrans &rarr;</a>
                    @endif
                    <script src="{{ \App\Services\MidtransService::snapJsUrl() }}" data-client-key="{{ config('payment.midtrans.client_key') }}"></script>
                @else
                    <form action="{{ route('orders.payment.midtrans', $pesanan) }}" method="POST">
                        @csrf
                        <x-button type="submit" class="w-full">Bayar via Midtrans (QRIS / VA)</x-button>
                    </form>
                @endif
            </div>
        @endif

        @if ($showManual)
            <form action="{{ route('orders.payment.resubmit', $pesanan) }}" method="POST" enctype="multipart/form-data" class="space-y-3 rounded-lg bg-white p-4">
                @csrf
                <label class="block text-sm font-semibold" for="payment-proof">Unggah bukti pembayaran manual</label>
                <input id="payment-proof" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required class="block w-full text-sm">
                @error('payment_proof')<p class="text-xs font-medium text-red-600" role="alert">{{ $message }}</p>@enderror
                <p class="text-xs text-amerta-muted">JPG, PNG, atau WebP hingga 5 MB.</p>
                <x-button type="submit" variant="{{ $showMidtrans ? 'secondary' : 'primary' }}" class="w-full">Kirim bukti pembayaran</x-button>
            </form>
        @endif
    </div>
    @endif
</section>
