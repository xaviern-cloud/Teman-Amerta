@php
    $formVariants = old('variants', $variants->map(fn ($variant) => [
        'id_varian' => $variant->id_varian,
        'nama' => $variant->nama,
        'harga' => $variant->harga,
        'ketersediaan' => $variant->ketersediaan,
    ])->all());

    if (!$formVariants) {
        $formVariants = [['nama' => '', 'harga' => '', 'ketersediaan' => 0]];
    }
@endphp

<x-admin-layout>
    <x-slot name="title">{{ $isEditing ? 'Edit Produk' : 'Tambah Produk' }} - TemanAmerta</x-slot>
    <x-slot name="header">{{ $isEditing ? 'Edit Produk' : 'Tambah Produk' }}</x-slot>

    <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="mx-auto max-w-4xl space-y-6">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <section class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div>
                <h1 class="font-display text-xl font-bold text-amerta-navy">Informasi produk</h1>
                <p class="mt-1 text-sm text-amerta-muted">Lengkapi detail yang akan terlihat di katalog.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Nama produk <span class="text-red-600">*</span></span>
                    <input name="nama" value="{{ old('nama', $produk->nama) }}" required maxlength="150" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy placeholder:text-amerta-muted focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                    @error('nama')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Kategori <span class="text-red-600">*</span></span>
                    <select name="id_kategori" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                        <option value="">Pilih kategori</option>
                        @foreach ($kategoriList as $category)
                            <option value="{{ $category->id_kategori }}" @selected((string) old('id_kategori', $produk->id_kategori) === (string) $category->id_kategori)>{{ $category->nama }}</option>
                        @endforeach
                    </select>
                    @error('id_kategori')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Harga dasar (Rp) <span class="text-red-600">*</span></span>
                    <input type="number" name="harga_dasar" value="{{ old('harga_dasar', $produk->harga_dasar) }}" min="0" step="1" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                    @error('harga_dasar')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Stok dasar</span>
                    <input type="number" name="ketersediaan_dasar" value="{{ old('ketersediaan_dasar', $produk->ketersediaan_dasar ?? 0) }}" min="0" step="1" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                    @error('ketersediaan_dasar')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>

            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Deskripsi <span class="text-red-600">*</span></span>
                <textarea name="deskripsi" rows="5" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">{{ old('deskripsi', $produk->deskripsi) }}</textarea>
                @error('deskripsi')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Status produk</span>
                    <select name="status" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 text-sm text-amerta-navy focus:border-amerta-primary focus:outline-none focus:ring-4 focus:ring-emerald-500/10">
                        <option value="AKTIF" @selected(old('status', $produk->status) === 'AKTIF')>Aktif</option>
                        <option value="NONAKTIF" @selected(old('status', $produk->status) === 'NONAKTIF')>Nonaktif</option>
                    </select>
                    @error('status')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Foto produk <span class="text-amerta-muted">(JPG, PNG, atau WebP, maks. 4 MB)</span></span>
                    <span class="block aspect-square w-full max-w-48 overflow-hidden rounded-lg bg-amerta-surface">
                        <img id="photo-preview" alt="Pratinjau foto produk" class="h-full w-full object-contain"
                            @if ($isEditing && $produk->imageUrl(400)) src="{{ $produk->imageUrl(400) }}" @else hidden @endif>
                    </span>
                    <input type="file" name="gambar" accept="image/jpeg,image/png,image/webp" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm text-amerta-navy file:mr-3 file:rounded-md file:border-0 file:bg-amerta-primary file:px-3 file:py-2 file:font-semibold file:text-white">
                    @error('gambar')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                    @if ($isEditing && $produk->imageUrl())
                        <span class="block text-xs text-amerta-muted">Foto saat ini tersimpan. Unggah file baru untuk menggantinya.</span>
                    @endif
                </label>
                @if ($isEditing && $produk->imageUrl())
                    <label class="flex items-center gap-2 text-sm font-semibold">
                        <input type="checkbox" name="hapus_gambar" value="1" @checked(old('hapus_gambar'))> Hapus foto saat ini ketika disimpan
                    </label>
                @endif
            </div>
        </section>

        <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Varian produk</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Opsional. Isi nama, harga, dan stok untuk setiap varian.</p>
                </div>
                <button type="button" id="add-variant" class="rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Tambah varian</button>
            </div>

            @error('variants')<p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror
            <div id="variant-list" class="space-y-3">
                @foreach ($formVariants as $index => $variant)
                    <div class="variant-row grid gap-3 rounded-lg border border-amerta-border bg-amerta-surface p-4 sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-end">
                        @if (!empty($variant['id_varian']))
                            <input type="hidden" name="variants[{{ $index }}][id_varian]" value="{{ $variant['id_varian'] }}">
                        @endif
                        <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                            <span>Nama varian</span>
                            <input name="variants[{{ $index }}][nama]" value="{{ $variant['nama'] ?? '' }}" maxlength="100" placeholder="Contoh: Ukuran M" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                            @error("variants.{$index}.nama")<span class="block text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                            <span>Harga varian (Rp)</span>
                            <input type="number" name="variants[{{ $index }}][harga]" value="{{ $variant['harga'] ?? '' }}" min="0" step="1" placeholder="Mengikuti harga dasar" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                            @error("variants.{$index}.harga")<span class="block text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                            <span>Stok</span>
                            <input type="number" name="variants[{{ $index }}][ketersediaan]" value="{{ $variant['ketersediaan'] ?? 0 }}" min="0" step="1" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                            @error("variants.{$index}.ketersediaan")<span class="block text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <button type="button" class="remove-variant rounded-lg px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-amerta-muted">Varian yang sudah dipakai pada keranjang atau pesanan tidak dapat dihapus.</p>
        </section>

        <div class="flex flex-wrap justify-end gap-3">
            <x-button href="{{ route('admin.produk.index') }}" variant="secondary">Batal</x-button>
            <x-button type="submit">{{ $isEditing ? 'Simpan perubahan' : 'Simpan produk' }}</x-button>
        </div>
    </form>
<script>
    (() => {
        const photoInput = document.querySelector('input[name="gambar"]');
        const preview = document.getElementById('photo-preview');
        const savedPhoto = preview.getAttribute('src');
        let previewUrl;
        photoInput.addEventListener('change', () => {
            if (previewUrl) URL.revokeObjectURL(previewUrl);
            const file = photoInput.files[0];
            previewUrl = file ? URL.createObjectURL(file) : null;
            const source = previewUrl || savedPhoto;
            preview.hidden = !source;
            if (source) preview.src = source;
            else preview.removeAttribute('src');
        });

        const list = document.getElementById('variant-list');
        const addButton = document.getElementById('add-variant');
        if (!list || !addButton) return;

        let nextIndex = {{ count($formVariants) }};

        addButton.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'variant-row grid gap-3 rounded-lg border border-amerta-border bg-amerta-surface p-4 sm:grid-cols-[1.2fr_1fr_1fr_auto] sm:items-end';
            row.innerHTML = `
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Nama varian</span><input name="variants[${nextIndex}][nama]" maxlength="100" placeholder="Contoh: Ukuran M" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></label>
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Harga varian (Rp)</span><input type="number" name="variants[${nextIndex}][harga]" min="0" step="1" placeholder="Mengikuti harga dasar" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></label>
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Stok</span><input type="number" name="variants[${nextIndex}][ketersediaan]" value="0" min="0" step="1" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></label>
                <button type="button" class="remove-variant rounded-lg px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Hapus</button>`;
            list.appendChild(row);
            nextIndex++;
        });

        list.addEventListener('click', (event) => {
            if (event.target.closest('.remove-variant')) event.target.closest('.variant-row').remove();
        });
    })();
</script>
</x-admin-layout>
