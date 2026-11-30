@php
    $remaining = $pesanan->batas_pembayaran
        ? max(0, $pesanan->batas_pembayaran->getTimestamp() - now()->getTimestamp())
        : 0;
    $destination = \App\Services\PaymentReservation::destination() ?? $pesanan->tujuan_pembayaran;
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
        @if (!empty($destination['demo']))
            <p class="rounded-lg bg-white p-3 text-sm font-semibold text-amerta-primary">Simulasi lokal. Jangan transfer uang. Gunakan gambar contoh sebagai bukti.</p>
        @endif
        <dl class="space-y-3 text-sm">
            <div><dt class="text-amerta-muted">Total pembayaran</dt><dd class="text-2xl font-bold">Rp {{ number_format($pesanan->total_pembayaran, 0, ',', '.') }}</dd></div>
            <div><dt class="text-amerta-muted">Bank / Metode dan nomor tujuan</dt><dd class="font-semibold">{{ $destination['bank'] }} · {{ $destination['account'] }}</dd></div>
            <div><dt class="text-amerta-muted">Nama penerima</dt><dd>{{ $destination['recipient'] }}</dd></div>
            @if (!empty($destination['instructions']))
                <div><dt class="text-amerta-muted">Catatan pembayaran</dt><dd>{{ $destination['instructions'] }}</dd></div>
            @endif
            <div><dt class="text-amerta-muted">Batas unggah bukti</dt><dd class="font-semibold">{{ $pesanan->batas_pembayaran->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</dd></div>
        </dl>
    </div>
    <form x-show="!expired" action="{{ route('orders.payment.resubmit', $pesanan) }}" method="POST" enctype="multipart/form-data" class="space-y-3 self-end rounded-lg bg-white p-4">
        @csrf
        <label class="block text-sm font-semibold" for="payment-proof">Unggah bukti pembayaran</label>
        <input id="payment-proof" type="file" name="payment_proof" accept="image/jpeg,image/png,image/webp" required class="block w-full text-sm">
        @error('payment_proof')<p class="text-xs font-medium text-red-600" role="alert">{{ $message }}</p>@enderror
        <p class="text-xs text-amerta-muted">JPG, PNG, atau WebP hingga 5 MB.</p>
        <x-button type="submit" class="w-full">Kirim bukti pembayaran</x-button>
    </form>
    @endif
</section>
