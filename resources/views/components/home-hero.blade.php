@props(['batch'])

<section class="amerta-intro" aria-labelledby="intro-title">
    <div class="min-w-0 space-y-5">
        <p class="intro-status"><span @class(['intro-dot', 'is-open' => $batch !== null])></span>{{ $batch ? 'Pre-order dibuka • Kuota tersedia' : 'Pre-order belum dibuka' }}</p>
        <h1 id="intro-title"><span class="anim-text-flow">Semua Kebutuhan<br>AMERTA?</span> <strong class="anim-box-popup" style="--popup-delay: 180ms;">Ada di Sini.</strong></h1>
        <p class="intro-description">Vendor percetakan, jasa cetak ID Card, lanyard, dan pre-order kebutuhan ospek serta event mahasiswa. Temukan perlengkapan penugasan, kit ospek, atribut busana, buku panduan, hingga ID Card custom.</p>
        <div class="intro-actions">
            <a href="{{ route('pages.catalog.index') }}" data-cta-action="catalog" x-motion-magnetic>Lihat Katalog Produk <span aria-hidden="true">&rarr;</span></a>
            <a href="{{ route('orders.track.form') }}" data-cta-action="track" x-motion-magnetic>Lacak Status Pesanan</a>
        </div>
    </div>
    <aside class="intro-batch interactive-card" data-tilt data-reveal-card aria-label="Informasi batch pre-order">
        <div class="flex flex-wrap items-center gap-3">
            <span class="batch-sticker">Batch AMERTA{{ $batch ? ' ' . $batch->tanggal_mulai->format('Y') : '' }}</span>
            <span class="text-xs font-bold text-amerta-primary">{{ $batch ? '● PO dibuka' : 'PO tutup' }}</span>
        </div>
        @if ($batch)
            @php
                $capacity = (int) $batch->batchProduk->sum('kuota');
                $booked = (int) $batch->batchProduk->sum('terpesan');
                $percent = $capacity ? round(100 * $booked / $capacity) : 0;
                $days = (int) today()->diffInDays($batch->tanggal_selesai->copy()->startOfDay());
            @endphp
            <h2>{{ $batch->nama }}</h2>
            <div class="batch-deadline">
                <strong>{{ $days > 0 ? "Sisa $days hari lagi" : 'Hari terakhir' }}</strong>
                <span>Berakhir {{ $batch->tanggal_selesai->locale('id')->translatedFormat('j F Y') }}</span>
            </div>
            <div>
                <div class="flex flex-wrap justify-between gap-2 text-sm"><strong>Kuota batch</strong><span>{{ $booked }} / {{ $capacity }} terpesan (<span class="tabular-nums" x-data="numberCounter({{ $percent }}, { suffix: '%' })">{{ $percent }}%</span>)</span></div>
                <progress class="batch-progress" aria-label="Kuota batch yang sudah terpesan" max="{{ max(1, $capacity) }}" value="{{ $booked }}"></progress>
            </div>
            <ul class="intro-tags" aria-label="Informasi pemesanan"><li>Pengambilan pesanan</li><li>Bayar penuh</li></ul>
        @else
            <h2>Menunggu batch berikutnya</h2>
            <p class="text-sm leading-relaxed">Kamu bisa melihat perlengkapan di katalog sambil menunggu pre-order dibuka.</p>
        @endif
    </aside>
</section>
