<x-admin-layout>
    <x-slot name="title">Tinjau Pengajuan #{{ $pengajuan->id_pengajuan }} - Admin TemanAmerta</x-slot>
    <x-slot name="header">Tinjau pengajuan custom</x-slot>

    <div class="mx-auto max-w-5xl space-y-5">
        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('admin.pengajuan-custom.index') }}" class="text-sm font-semibold text-amerta-muted hover:text-amerta-primary">← Kembali ke daftar pengajuan</a>
                <h1 class="mt-2 font-display text-2xl font-bold text-amerta-navy">{{ $pengajuan->nama_produk }}</h1>
                <p class="mt-1 text-xs text-amerta-muted">Oleh {{ $pengajuan->pengguna?->nama ?? '—' }} ({{ $pengajuan->pengguna?->email }}) · {{ $pengajuan->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
            </div>
            <span class="rounded-full bg-amerta-surface px-3 py-1.5 text-sm font-semibold text-amerta-navy">{{ $pengajuan->status }}</span>
        </div>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5">
                <h2 class="font-display text-lg font-bold text-amerta-navy">Kolom chat dengan Maba</h2>

                <div class="space-y-3 rounded-lg bg-amerta-surface p-4 max-h-96 overflow-y-auto">
                    @forelse ($pengajuan->pesan as $msg)
                        <div @class([
                            'rounded-lg p-3 text-sm',
                            'bg-white border border-amerta-border mr-auto max-w-[85%]' => ! $msg->is_admin,
                            'bg-[#153373] text-white ml-auto max-w-[85%]' => $msg->is_admin,
                        ])>
                            <div class="flex items-center justify-between gap-3 text-xs opacity-80">
                                <strong>{{ $msg->is_admin ? 'Admin / Panitia' : ($msg->pengguna?->nama ?? 'Maba') }}</strong>
                                <span>{{ $msg->created_at?->timezone('Asia/Jakarta')->format('d M, H:i') }} WIB</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line">{{ $msg->pesan }}</p>
                        </div>
                    @empty
                        <p class="text-center text-sm text-amerta-muted">Belum ada percakapan.</p>
                    @endforelse
                </div>

                <form action="{{ route('admin.pengajuan-custom.messages.store', $pengajuan) }}" method="POST" class="flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <input type="text" name="pesan" required maxlength="2000" placeholder="Tulis balasan untuk Maba..." class="account-input mt-0 flex-1">
                    <x-button type="submit">Kirim balasan</x-button>
                </form>
            </section>

            <aside class="space-y-5 rounded-xl border border-amerta-border bg-white p-5">
                <div class="space-y-2 text-sm">
                    <h2 class="font-semibold text-amerta-navy">Detail usulan</h2>
                    <p><span class="text-amerta-muted">Kategori:</span> {{ $pengajuan->kategori_usulan ?: 'Umum' }}</p>
                    <p><span class="text-amerta-muted">Jumlah estimasi:</span> <strong>{{ $pengajuan->jumlah_estimasi }} unit</strong></p>
                    <p class="whitespace-pre-line text-amerta-secondary-text">{{ $pengajuan->deskripsi }}</p>
                    @if ($pengajuan->referensi_desain)
                        <a href="{{ route('admin.pengajuan-custom.reference', $pengajuan) }}" class="inline-flex font-semibold text-amerta-primary hover:underline">Unduh referensi desain</a>
                    @endif
                </div>

                <form action="{{ route('admin.pengajuan-custom.update', $pengajuan) }}" method="POST" class="space-y-3 border-t border-amerta-border pt-4">
                    @csrf
                    @method('PATCH')
                    <h3 class="font-semibold text-amerta-navy">Keputusan &amp; estimasi</h3>
                    <label class="block text-sm font-medium">Status
                        <select name="status" class="account-input">
                            @foreach (\App\Models\PengajuanCustom::STATUSES as $st)
                                <option value="{{ $st }}" @selected(old('status', $pengajuan->status) === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-medium">Estimasi harga satuan (Rp)
                        <input type="number" name="estimasi_harga" min="0" step="100" value="{{ old('estimasi_harga', $pengajuan->estimasi_harga) }}" class="account-input">
                    </label>
                    <label class="block text-sm font-medium">Catatan admin
                        <textarea name="catatan_admin" rows="3" maxlength="2000" class="account-input">{{ old('catatan_admin', $pengajuan->catatan_admin) }}</textarea>
                    </label>
                    <x-button type="submit" class="w-full">Simpan keputusan</x-button>
                </form>
            </aside>
        </div>
    </div>
</x-admin-layout>
