<x-layouts.app :title="$pengajuan->nama_produk . ' - Pengajuan Custom TemanAmerta'">
    <section class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('custom-requests.index') }}" class="text-sm font-semibold text-amerta-muted hover:text-amerta-primary">← Kembali ke pengajuan &amp; FAQ</a>
            <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Pengajuan custom #{{ $pengajuan->id_pengajuan }}</p>
                    <h1 class="mt-1 font-display text-2xl font-bold text-amerta-navy">{{ $pengajuan->nama_produk }}</h1>
                    <p class="mt-1 text-xs text-amerta-muted">Diajukan {{ $pengajuan->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                </div>
                <span class="rounded-full bg-amerta-surface px-3 py-1.5 text-sm font-semibold text-amerta-navy">{{ $pengajuan->status }}</span>
            </div>
        </div>

        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                <h2 class="font-display text-lg font-bold text-amerta-navy">Kolom chat &amp; diskusi panitia</h2>

                <div class="space-y-3 rounded-lg bg-amerta-surface p-4 max-h-96 overflow-y-auto">
                    @forelse ($pengajuan->pesan as $msg)
                        <div @class([
                            'rounded-lg p-3 text-sm',
                            'bg-white border border-amerta-border ml-auto max-w-[85%]' => ! $msg->is_admin,
                            'bg-[#153373] text-white mr-auto max-w-[85%]' => $msg->is_admin,
                        ])>
                            <div class="flex items-center justify-between gap-3 text-xs opacity-80">
                                <strong>{{ $msg->is_admin ? 'Admin / Panitia' : ($msg->pengguna?->nama ?? 'Anda') }}</strong>
                                <span>{{ $msg->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line">{{ $msg->pesan }}</p>
                        </div>
                    @empty
                        <p class="text-center text-sm text-amerta-muted">Belum ada pesan. Tanyakan detail desain, bahan, atau estimasi ke panitia di bawah.</p>
                    @endforelse
                </div>

                <form action="{{ route('custom-requests.messages.store', $pengajuan) }}" method="POST" class="flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <input type="text" name="pesan" required maxlength="2000" placeholder="Tulis pertanyaan atau detail tambahan untuk panitia..." class="account-input mt-0 flex-1">
                    <x-button type="submit">Kirim pesan</x-button>
                </form>
            </section>

            <aside class="h-fit space-y-4 rounded-xl border border-amerta-border bg-white p-5">
                <h2 class="font-semibold text-amerta-navy">Rincian pengajuan</h2>
                <dl class="space-y-2.5 text-sm">
                    @if ($pengajuan->kategori_usulan)
                        <div><dt class="text-amerta-muted">Kategori usulan</dt><dd class="font-medium">{{ $pengajuan->kategori_usulan }}</dd></div>
                    @endif
                    <div><dt class="text-amerta-muted">Perkiraan jumlah</dt><dd class="font-semibold">{{ $pengajuan->jumlah_estimasi }} unit</dd></div>
                    <div><dt class="text-amerta-muted">Spesifikasi</dt><dd class="whitespace-pre-line text-amerta-secondary-text">{{ $pengajuan->deskripsi }}</dd></div>
                    @if ($pengajuan->estimasi_harga)
                        <div><dt class="text-amerta-muted">Estimasi harga satuan</dt><dd class="font-bold text-amerta-primary">Rp {{ number_format((float) $pengajuan->estimasi_harga, 0, ',', '.') }}</dd></div>
                    @endif
                    @if ($pengajuan->catatan_admin)
                        <div class="rounded-lg bg-amerta-surface p-3"><dt class="text-xs font-semibold text-amerta-muted">Catatan panitia</dt><dd class="mt-1 text-amerta-navy">{{ $pengajuan->catatan_admin }}</dd></div>
                    @endif
                </dl>
                @if ($pengajuan->referensi_desain)
                    <a href="{{ route('custom-requests.reference', $pengajuan) }}" class="inline-flex text-sm font-semibold text-amerta-primary hover:underline">Unduh referensi desain</a>
                @endif
            </aside>
        </div>
    </section>
</x-layouts.app>
