@php($whatsapp = preg_replace('/\D/', '', (string) config('services.support.whatsapp')))
<footer class="amerta-footer">
    <div class="footer-strip overflow-hidden">
        <div class="amerta-ticker-track">
            @for ($track = 0; $track < 2; $track++)
                <div class="amerta-ticker-group shrink-0 whitespace-nowrap py-2 text-xs font-extrabold uppercase tracking-wide text-[#153373]" @if ($track === 1) aria-hidden="true" @endif>
                    <a href="{{ route('panduan_buku_fakultas') }}" class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap hover:underline" @if ($track === 1) tabindex="-1" @endif>
                        <span aria-hidden="true">★</span>
                        <span>PANDUAN PERLENGKAPAN OSPEK, CETAK ID CARD &amp; ATRIBUT EVENT KAMPUS</span>
                    </a>
                    <a href="{{ route('pages.catalog.index') }}" class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap hover:underline" @if ($track === 1) tabindex="-1" @endif>
                        <span aria-hidden="true">★</span>
                        <span>BISA KUSTOM NAMA, NIM &amp; DESAIN ATRIBUT</span>
                    </a>
                    <a href="{{ route('orders.track.form') }}" class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap hover:underline" @if ($track === 1) tabindex="-1" @endif>
                        <span aria-hidden="true">★</span>
                        <span>SISTEM BATCH PRE-ORDER TERJADWAL</span>
                    </a>
                </div>
            @endfor
        </div>
    </div>
    <div class="footer-wrap footer-columns">
        <div>
            <a href="{{ route('home') }}" class="footer-brand">TemanAmerta</a>
            <p class="footer-label">Jasa Cetak ID Card &amp; Ospek Kit</p>
            <p class="footer-description">Vendor percetakan, cetak ID Card, dan perlengkapan atribut ospek maupun event kampus berbasis batch pre-order.</p>
        </div>
        <nav aria-label="Katalog di footer">
            <h2>Katalog</h2>
            <a href="{{ route('pages.catalog.index') }}">Semua perlengkapan AMERTA</a>
            <a href="{{ route('pages.catalog.index', ['q' => 'Kemeja']) }}">Kemeja ospek</a>
            <a href="{{ route('pages.catalog.index', ['q' => 'ID Card']) }}">ID Card AMERTA &amp; fakultas</a>
        </nav>
        <nav aria-label="Panduan di footer">
            <h2>Panduan</h2>
            <a href="{{ route('panduan_buku_fakultas') }}">Buku panduan fakultas</a>
            <a href="{{ route('orders.track.form') }}">Lacak status pesanan</a>
            <a href="{{ route('orders.mine') }}">Riwayat pesanan</a>
        </nav>
        <div>
            <h2>Bantuan Cepat</h2>
            <div class="footer-help">
                <strong>WhatsApp Care AMERTA</strong>
                <p>Senin – Minggu<br>08.00 – 22.00 WIB</p>
                @if ($whatsapp)
                    <a href="https://wa.me/{{ $whatsapp }}">Hubungi Admin</a>
                @else
                    <details>
                        <summary>Hubungi Admin</summary>
                        <p>Kontak demo: +62 8xx xxxx xxxx</p>
                        <a class="footer-tracking-link" href="{{ route('orders.track.form') }}">Lacak pesananmu &rarr;</a>
                    </details>
                @endif
            </div>
        </div>
    </div>
    <div class="footer-base"><div class="footer-wrap"><span>&copy; {{ date('Y') }} TemanAmerta</span><strong>Percetakan &amp; Atribut Event Kampus · Surabaya</strong></div></div>
</footer>
