<x-admin-layout>
    <x-slot name="title">Dashboard Admin - TemanAmerta</x-slot>
    <x-slot name="header">Dashboard</x-slot>

    <div class="space-y-8">
        <section class="rounded-xl border border-amerta-border bg-amerta-surface p-6 sm:p-8">
            <p class="text-sm font-medium text-amerta-muted">Selamat datang, {{ auth()->user()?->nama ?? 'Admin' }}</p>
            <h2 class="mt-2 font-display text-2xl font-bold text-amerta-navy sm:text-3xl">Kelola katalog TemanAmerta</h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-amerta-secondary-text">Kelola katalog, tinjau bukti pembayaran, dan ikuti pemenuhan pesanan dari panel ini.</p>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan TemanAmerta" data-stagger-grid>
            @foreach ([
                ['Total produk', $totalProduk, 'produk'],
                ['Produk aktif', $produkAktif, 'aktif'],
                ['Kategori', $totalKategori, 'kategori'],
                ['Total pesanan', $totalPesanan, 'pesanan'],
                ['Perlu verifikasi', $perluVerifikasi, 'pembayaran'],
            ] as [$label, $value, $icon])
                <article class="interactive-card rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm" data-tilt>
                    <div class="flex items-center gap-2.5">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-amerta-soft text-amerta-primary"><x-admin-icon :name="$icon" /></span>
                        <p class="text-sm font-medium text-amerta-secondary-text">{{ $label }}</p>
                    </div>
                    <p class="mt-2 font-display text-3xl font-bold text-amerta-navy tabular-nums" x-data="numberCounter({{ (int) $value }})">{{ number_format($value) }}</p>
                </article>
            @endforeach
        </section>

        <section class="space-y-4">
            <div>
                <h2 class="font-display text-xl font-bold text-amerta-navy">Aksi cepat</h2>
                <p class="mt-1 text-sm text-amerta-muted">Pilih bagian yang ingin dikelola.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" data-stagger-grid>
                <a href="{{ route('admin.produk.index') }}" class="interactive-card rounded-xl border border-amerta-border bg-white p-5">
                    <h3 class="flex items-center gap-2.5 font-semibold text-amerta-navy"><x-admin-icon name="produk" class="text-amerta-primary" />Kelola produk</h3>
                    <p class="mt-1 text-sm leading-relaxed text-amerta-muted">Tambah produk, ubah harga, atur stok dan varian.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-amerta-primary">Buka produk <span class="ml-1" aria-hidden="true">→</span></span>
                </a>
                <a href="{{ route('admin.kategori.index') }}" class="interactive-card rounded-xl border border-amerta-border bg-white p-5">
                    <h3 class="flex items-center gap-2.5 font-semibold text-amerta-navy"><x-admin-icon name="kategori" class="text-amerta-primary" />Kelola kategori</h3>
                    <p class="mt-1 text-sm leading-relaxed text-amerta-muted">Atur pengelompokan produk di katalog pelanggan.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-amerta-primary">Buka kategori <span class="ml-1" aria-hidden="true">→</span></span>
                </a>
                <a href="{{ route('admin.pengguna.index') }}" class="interactive-card rounded-xl border border-amerta-border bg-white p-5">
                    <h3 class="flex items-center gap-2.5 font-semibold text-amerta-navy"><x-admin-icon name="pengguna" class="text-amerta-primary" />Lihat pengguna</h3>
                    <p class="mt-1 text-sm leading-relaxed text-amerta-muted">Tinjau akun yang sudah terdaftar di TemanAmerta.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-amerta-primary">Buka pengguna <span class="ml-1" aria-hidden="true">→</span></span>
                </a>
                <a href="{{ route('admin.pesanan.index') }}" class="interactive-card rounded-xl border border-amerta-border bg-white p-5">
                    <h3 class="flex items-center gap-2.5 font-semibold text-amerta-navy"><x-admin-icon name="pesanan" class="text-amerta-primary" />Kelola pesanan</h3>
                    <p class="mt-1 text-sm leading-relaxed text-amerta-muted">Tinjau data pesanan dan perbarui tahap pemenuhan.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-amerta-primary">Buka pesanan <span class="ml-1" aria-hidden="true">→</span></span>
                </a>
                <a href="{{ route('admin.pembayaran.index') }}" class="interactive-card rounded-xl border border-amerta-border bg-white p-5">
                    <h3 class="flex items-center gap-2.5 font-semibold text-amerta-navy"><x-admin-icon name="pembayaran" class="text-amerta-primary" />Verifikasi pembayaran</h3>
                    <p class="mt-1 text-sm leading-relaxed text-amerta-muted">Periksa bukti pembayaran dan catat hasil verifikasi.</p>
                    <span class="mt-4 inline-flex text-sm font-semibold text-amerta-primary">Buka verifikasi <span class="ml-1" aria-hidden="true">→</span></span>
                </a>
            </div>
        </section>

        @isset($storageStats)
            <section class="rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6" aria-label="Ringkasan Storage & Media">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg font-bold text-amerta-navy">Monitoring Storage &amp; Media</h2>
                        <p class="mt-0.5 text-xs text-amerta-muted">Pemisahan media publik ({{ strtoupper($storageStats['public_provider']) }}) dan file privat ({{ $storageStats['private_disk'] }}).</p>
                    </div>
                    <span class="rounded-full bg-amerta-surface px-3 py-1 text-xs font-bold text-amerta-navy">
                        Provider Publik: {{ strtoupper($storageStats['public_provider']) }}
                    </span>
                </div>
                <div class="mt-4 grid gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">Katalog (Cloud)</p><p class="mt-1 font-display text-xl font-bold text-amerta-navy tabular-nums">{{ $storageStats['product_cloudinary'] }}</p></div>
                    <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">Katalog (Lokal)</p><p class="mt-1 font-display text-xl font-bold text-amerta-navy tabular-nums">{{ $storageStats['product_local'] }}</p></div>
                    <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">Foto Personalisasi</p><p class="mt-1 font-display text-xl font-bold text-amerta-navy tabular-nums">{{ $storageStats['personalization_files'] }}</p></div>
                    <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">Guidebook PDF</p><p class="mt-1 font-display text-xl font-bold text-amerta-navy tabular-nums">{{ $storageStats['guidebook_files'] }}</p></div>
                    <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">Lampiran Custom</p><p class="mt-1 font-display text-xl font-bold text-amerta-navy tabular-nums">{{ $storageStats['request_attachments'] }}</p></div>
                    <div class="rounded-lg bg-amerta-surface p-3"><p class="text-xs text-amerta-muted">File Sementara</p><p class="mt-1 font-display text-xl font-bold text-amerta-navy tabular-nums">{{ $storageStats['temp_files'] }}</p></div>
                </div>
            </section>
        @endisset
    </div>
</x-admin-layout>
