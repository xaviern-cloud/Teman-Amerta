<x-layouts.app title="Pengajuan Produk Custom & FAQ - TemanAmerta">
    <section class="mx-auto max-w-5xl space-y-8">
        <header class="space-y-2">
            <div><span class="anim-box-popup inline-flex items-center rounded-lg border border-amerta-primary/30 bg-amerta-soft px-3 py-1 text-xs font-bold tracking-wide text-amerta-primary">Layanan Maba</span></div>
            <h1 class="anim-text-flow font-display text-3xl font-bold text-amerta-navy">Pengajuan Produk Custom &amp; FAQ</h1>
            <p class="text-sm text-amerta-muted">Butuh perlengkapan atau desain khusus di luar katalog? Ajukan di sini atau baca pertanyaan yang sering diajukan.</p>
        </header>

        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
            <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                <h2 class="font-display text-xl font-bold text-amerta-navy">Ajukan produk custom</h2>

                @auth
                    <form action="{{ route('custom-requests.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label for="nama_produk" class="block text-sm font-semibold text-amerta-navy">Nama produk / kebutuhan</label>
                            <input id="nama_produk" name="nama_produk" type="text" required minlength="3" maxlength="150"
                                value="{{ old('nama_produk') }}" placeholder="Contoh: Lanyard Fakultas Vokasi Custom" class="account-input">
                            @error('nama_produk')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="kategori_usulan" class="block text-sm font-semibold text-amerta-navy">Kategori usulan (opsional)</label>
                                <input id="kategori_usulan" name="kategori_usulan" type="text" maxlength="100"
                                    value="{{ old('kategori_usulan') }}" placeholder="Contoh: Atribut / Pakaian" class="account-input">
                            </div>
                            <div>
                                <label for="jumlah_estimasi" class="block text-sm font-semibold text-amerta-navy">Perkiraan jumlah (unit)</label>
                                <input id="jumlah_estimasi" name="jumlah_estimasi" type="number" min="1" max="10000" required
                                    value="{{ old('jumlah_estimasi', 1) }}" class="account-input">
                                @error('jumlah_estimasi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label for="deskripsi" class="block text-sm font-semibold text-amerta-navy">Spesifikasi &amp; detail kebutuhan</label>
                            <textarea id="deskripsi" name="deskripsi" rows="4" required minlength="10" maxlength="2000"
                                placeholder="Jelaskan bahan, ukuran, warna, tulisan/logo, atau deadline yang diinginkan..." class="account-input">{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="referensi_desain" class="block text-sm font-semibold text-amerta-navy">Contoh desain / sketsa (opsional)</label>
                            <input id="referensi_desain" name="referensi_desain" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1.5 block w-full text-sm">
                            <p class="mt-1 text-xs text-amerta-muted">JPG, PNG, WebP, atau PDF maks. 5 MB.</p>
                            @error('referensi_desain')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <x-button type="submit" class="w-full">Kirim pengajuan custom</x-button>
                    </form>
                @else
                    <div class="space-y-4 rounded-lg bg-amerta-surface p-5">
                        <p class="text-sm text-amerta-secondary-text">Masuk dengan akun Maba Anda untuk mengajukan produk custom dan berdiskusi langsung dengan panitia melalui kolom chat.</p>
                        <div class="flex flex-wrap gap-3">
                            <x-button :href="route('login')">Masuk untuk mengajukan</x-button>
                            <x-button :href="route('register')" variant="secondary">Daftar akun baru</x-button>
                        </div>
                    </div>
                @endauth
            </section>

            <section id="faq" class="scroll-mt-36 space-y-4 rounded-xl border border-amerta-border bg-amerta-surface p-5 sm:p-6">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">FAQ (Pertanyaan Umum)</h2>
                    <p class="mt-1 text-xs text-amerta-muted">Klik pertanyaan di bawah untuk melihat jawaban cepat.</p>
                </div>

                <div class="space-y-2.5">
                    @forelse ($faqs as $faq)
                        <details id="faq-{{ $faq->getKey() }}" class="motion-expand-card scroll-mt-36 rounded-lg border border-amerta-border bg-white p-3.5" x-motion-expand @if($loop->first) open @endif>
                            <summary class="flex cursor-pointer items-center justify-between gap-2 font-semibold text-amerta-navy">
                                <span>
                                    <span class="mr-2 rounded bg-amerta-soft px-2 py-0.5 text-[11px] font-bold text-amerta-primary">{{ $faq->kategori }}</span>
                                    {{ $faq->pertanyaan }}
                                </span>
                                <svg class="motion-chevron h-4 w-4 shrink-0 text-amerta-muted" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </summary>
                            <p class="mt-2.5 border-t border-amerta-border pt-2.5 text-sm leading-relaxed text-amerta-secondary-text">{{ $faq->jawaban }}</p>
                        </details>
                    @empty
                        <p class="text-sm text-amerta-muted">Belum ada FAQ tersedia.</p>
                    @endforelse
                </div>
            </section>
        </div>

        @auth
            <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                <h2 class="font-display text-xl font-bold text-amerta-navy">Riwayat pengajuan saya</h2>
                @if ($myRequests->isNotEmpty())
                    <div class="divide-y divide-amerta-border">
                        @foreach ($myRequests as $item)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="min-w-0">
                                    <p class="font-semibold text-amerta-navy">{{ $item->nama_produk }} <span class="text-xs font-normal text-amerta-muted">· {{ $item->jumlah_estimasi }} unit</span></p>
                                    <p class="mt-0.5 text-xs text-amerta-muted">
                                        Diajukan {{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB · {{ $item->pesan_count }} pesan chat
                                        @if ($item->estimasi_harga)
                                            · Estimasi Rp {{ number_format((float) $item->estimasi_harga, 0, ',', '.') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full bg-amerta-surface px-3 py-1 text-xs font-semibold text-amerta-navy">{{ $item->status }}</span>
                                    <x-button :href="route('custom-requests.show', $item)" variant="secondary">Buka &amp; Chat</x-button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($myRequests->hasPages())<div class="pt-2">{{ $myRequests->links() }}</div>@endif
                @else
                    <p class="text-sm text-amerta-muted">Belum ada pengajuan custom. Gunakan formulir di atas bila Anda ingin mengusulkan produk baru.</p>
                @endif
            </section>
        @endauth
    </section>
</x-layouts.app>
