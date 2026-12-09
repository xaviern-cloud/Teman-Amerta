<x-admin-layout>
    <x-slot name="title">Pengajuan Custom &amp; FAQ - Admin TemanAmerta</x-slot>
    <x-slot name="header">Pengajuan custom &amp; FAQ</x-slot>

    <x-admin-import-actions module="faq" label="Impor FAQ" />

    <div class="space-y-8">
        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl font-bold text-amerta-navy">Daftar pengajuan produk custom Maba</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Tinjau usulan produk dari Maba, beri estimasi harga, dan balas melalui kolom chat.</p>
                </div>
                <form method="GET" action="{{ route('admin.pengajuan-custom.index') }}" class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()" class="account-input mt-0">
                        <option value="">Semua status</option>
                        @foreach (\App\Models\PengajuanCustom::STATUSES as $st)
                            <option value="{{ $st }}" @selected($status === $st)>{{ $st }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            <div class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-sm">
                        <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Produk Usulan</th>
                                <th class="px-5 py-3 font-semibold">Pengaju</th>
                                <th class="px-5 py-3 font-semibold">Jumlah</th>
                                <th class="px-5 py-3 font-semibold">Status</th>
                                <th class="px-5 py-3 font-semibold">Chat</th>
                                <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amerta-border">
                            @forelse ($requests as $item)
                                <tr>
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-amerta-navy">{{ $item->nama_produk }}</p>
                                        <p class="text-xs text-amerta-muted">{{ $item->kategori_usulan ?: 'Umum' }} · {{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="font-medium text-amerta-navy">{{ $item->pengguna?->nama ?? '—' }}</p>
                                        <p class="text-xs text-amerta-muted">{{ $item->pengguna?->email }}</p>
                                    </td>
                                    <td class="px-5 py-4 font-semibold">{{ $item->jumlah_estimasi }} unit</td>
                                    <td class="px-5 py-4"><span class="rounded-full bg-amerta-surface px-2.5 py-1 text-xs font-semibold text-amerta-navy">{{ $item->status }}</span></td>
                                    <td class="px-5 py-4 text-amerta-secondary-text">{{ $item->pesan_count }} pesan</td>
                                    <td class="px-5 py-4 text-right">
                                        <a href="{{ route('admin.pengajuan-custom.show', $item) }}" class="font-semibold text-amerta-primary hover:underline">Tinjau &amp; Balas</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-10 text-center text-amerta-muted">Belum ada pengajuan produk custom.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($requests->hasPages())<div class="border-t border-amerta-border px-5 py-3">{{ $requests->links() }}</div>@endif
            </div>
        </section>

        <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
            <div class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
                <h2 class="font-display text-lg font-bold text-amerta-navy">Tambah FAQ baru</h2>
                <form action="{{ route('admin.faq.store') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="faq-kategori" class="block text-sm font-semibold">Kategori</label>
                        <input id="faq-kategori" type="text" name="kategori" required maxlength="80" value="{{ old('kategori', 'Umum') }}" class="account-input">
                    </div>
                    <div>
                        <label for="faq-pertanyaan" class="block text-sm font-semibold">Pertanyaan</label>
                        <input id="faq-pertanyaan" type="text" name="pertanyaan" required minlength="5" maxlength="255" value="{{ old('pertanyaan') }}" class="account-input">
                    </div>
                    <div>
                        <label for="faq-jawaban" class="block text-sm font-semibold">Jawaban</label>
                        <textarea id="faq-jawaban" name="jawaban" rows="3" required minlength="5" maxlength="2000" class="account-input">{{ old('jawaban') }}</textarea>
                    </div>
                    <div>
                        <label for="faq-urutan" class="block text-sm font-semibold">Urutan tampil</label>
                        <input id="faq-urutan" type="number" name="urutan" min="0" max="999" value="{{ old('urutan', 10) }}" class="account-input">
                    </div>
                    <x-button type="submit">Simpan FAQ</x-button>
                </form>
            </div>

            <div class="space-y-3 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
                <h2 class="font-display text-lg font-bold text-amerta-navy">Daftar FAQ aktif</h2>
                <div class="divide-y divide-amerta-border" data-motion-sortable x-motion-sortable>
                    @forelse ($faqs as $faq)
                        <div class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0" data-sort-item data-sort-id="{{ $faq->getKey() }}">
                            <div class="flex items-start gap-2.5">
                                <span class="motion-drag-handle mt-1 text-amerta-muted hover:text-amerta-navy" title="Seret untuk atur pratinjau urutan" aria-hidden="true">⋮⋮</span>
                                <div>
                                    <p class="text-xs font-semibold text-amerta-primary">{{ $faq->kategori }} · Urutan {{ $faq->urutan }}</p>
                                    <p class="font-semibold text-amerta-navy">{{ $faq->pertanyaan }}</p>
                                    <p class="mt-1 text-xs text-amerta-secondary-text">{{ $faq->jawaban }}</p>
                                </div>
                            </div>
                            <form action="{{ route('admin.faq.destroy', $faq) }}" method="POST">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-red-700 hover:underline">Hapus</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-sm text-amerta-muted">Belum ada FAQ.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-admin-layout>
