@php
    $steps = [
        ['Pilih Produk & Batch', 'Pilih atribut atau paket penugasan yang kamu perlukan. Periksa sisa kuota pada batch yang sedang dibuka.', 'Langkah Awal', 'M4 8h16l-1 12H5L4 8Zm4 0V6a4 4 0 0 1 8 0v2'],
        ['Isi Data Custom', 'Lengkapi data yang diminta pada produk pilihanmu, seperti foto diri atau kelompok gugus untuk ID card.', 'Validasi Format Otomatis', 'M6 3h9l4 4v14H6V3Zm8 0v5h5M9 12h7m-7 4h5'],
        ['Transfer & Unggah Bukti', 'Transfer sesuai total dan rekening pada pesanan. Unggah bukti pembayaran sebelum batas waktunya.', 'Bukti Pembayaran', 'M3 5h18v14H3V5Zm0 5h18M6 15h4'],
        ['Verifikasi & Ambil', 'Pantau status melalui Lacak Pesanan. Setelah siap diambil, buka Pesanan Saya untuk melihat jadwal dan lokasi pengambilan.', 'Pengambilan di Kampus', 'm3 7 9-4 9 4-9 4-9-4Zm0 0v10l9 4 9-4V7m-9 4v10'],
    ];
@endphp

<section aria-labelledby="ordering-steps-title" class="px-3 pb-12 pt-10 font-sans text-amerta-navy sm:px-6 sm:pb-20">
    <header class="mx-auto max-w-xl text-center">
        <span class="anim-box-popup inline-block rounded-lg border-2 border-amerta-navy bg-[#FFD9E4] px-3 py-1 text-xs font-extrabold uppercase tracking-wide shadow-[2px_2px_0_#153373]">Alur Pemesanan Mudah</span>
        <h2 id="ordering-steps-title" class="anim-text-flow mt-2 font-display text-3xl font-bold leading-tight sm:text-[40px]">
            4 Langkah Praktis Sampai Barang di Tanganmu
        </h2>
        <p class="mt-2 text-base font-medium text-amerta-secondary-text">Bebas ribet isi form Google Sheet acak-acakan. Semua transaksi transparan dan terlacak rapi!</p>
    </header>
    <ol class="mt-12 grid list-none gap-6 sm:grid-cols-2 lg:grid-cols-4" data-stagger-grid>
        @foreach ($steps as [$title, $description, $note, $icon])
            <li class="interactive-card relative flex flex-col rounded-2xl border-2 border-amerta-navy bg-white px-5 pb-5 pt-7 shadow-[4px_4px_0_#153373]">
                <span aria-hidden="true" @class(['absolute -left-3 -top-3 grid h-8 w-8 place-items-center rounded-lg border-2 border-amerta-navy font-display text-sm font-extrabold shadow-[2px_2px_0_#153373]', 'bg-[#FFE259]' => $loop->odd, 'bg-amerta-pink text-white' => $loop->even])>{{ sprintf('%02d', $loop->iteration) }}</span>
                <span class="mb-4 grid h-12 w-12 place-items-center rounded-xl border-2 border-amerta-navy bg-[#EAE8E4]" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="{{ $icon }}" /></svg>
                </span>
                <h3 class="font-display text-lg font-bold">{{ $title }}</h3>
                <p class="mb-4 mt-2 grow text-sm leading-5 text-amerta-secondary-text">{{ $description }}</p>
                <p class="border-t border-amerta-border pt-2 text-xs font-bold text-amerta-pink">{{ $note }}</p>
            </li>
        @endforeach
    </ol>
</section>
