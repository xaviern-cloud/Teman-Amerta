@php
    $templateFields = old('fields', $fields->map(fn ($field) => [
        'id_kolom_kustom' => $field->id_kolom_kustom,
        'nama_kolom' => $field->nama_kolom,
        'tipe_masukan' => $field->tipe_masukan,
        'wajib' => $field->wajib,
        'aturan_validasi' => $field->aturan_validasi,
        'petunjuk' => $field->petunjuk,
        'opsi_pilihan_text' => implode("\n", $field->opsi_pilihan ?? []),
    ])->all());

    if (!$templateFields) {
        $templateFields = [['nama_kolom' => '', 'tipe_masukan' => 'text', 'wajib' => false, 'petunjuk' => '', 'opsi_pilihan_text' => '']];
    }
@endphp

<x-admin-layout>
    <x-slot name="title">{{ $isEditing ? 'Edit Template' : 'Buat Template' }} - TemanAmerta</x-slot>
    <x-slot name="header">{{ $isEditing ? 'Edit template kustom' : 'Buat template kustom' }}</x-slot>

    <form action="{{ $formAction }}" method="POST" enctype="multipart/form-data" class="mx-auto max-w-5xl space-y-6">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <section class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div>
                <h1 class="font-display text-xl font-bold text-amerta-navy">Informasi template</h1>
                <p class="mt-1 text-sm text-amerta-muted">Template menentukan data tambahan yang diminta untuk suatu produk.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Produk <span class="text-red-600">*</span></span>
                    <select name="id_produk" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                        <option value="">Pilih produk</option>
                        @foreach ($produkList as $product)
                            <option value="{{ $product->id_produk }}" @selected((string) old('id_produk', $template->id_produk) === (string) $product->id_produk)>{{ $product->nama }}</option>
                        @endforeach
                    </select>
                    @error('id_produk')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Nama template <span class="text-red-600">*</span></span>
                    <input name="nama_template" value="{{ old('nama_template', $template->nama_template) }}" maxlength="150" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                    @error('nama_template')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Jenis template <span class="text-red-600">*</span></span>
                    <input name="jenis_template" value="{{ old('jenis_template', $template->jenis_template) }}" maxlength="20" placeholder="Contoh: IDENTITAS" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                    @error('jenis_template')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Fakultas <span class="font-normal text-amerta-muted">(opsional)</span></span>
                    <input name="fakultas" value="{{ old('fakultas', $template->fakultas) }}" maxlength="150" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                    @error('fakultas')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Tahun <span class="text-red-600">*</span></span>
                    <input type="number" name="tahun" value="{{ old('tahun', $template->tahun) }}" min="2000" max="2100" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                    @error('tahun')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Status</span>
                    <select name="status" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                        <option value="AKTIF" @selected(old('status', $template->status) === 'AKTIF')>Aktif</option>
                        <option value="NONAKTIF" @selected(old('status', $template->status) === 'NONAKTIF')>Nonaktif</option>
                    </select>
                    @error('status')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>

            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Panduan PDF <span class="font-normal text-amerta-muted">(opsional, maks. 10 MB)</span></span>
                <span class="block text-xs text-amerta-muted">Tampil di halaman Panduan saat template dan produk aktif.</span>
                <input type="file" name="guidebook" accept="application/pdf" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-amerta-primary file:px-3 file:py-2 file:font-semibold file:text-white">
                @if ($isEditing && $template->guidebook)
                    <span class="block text-xs text-amerta-muted">{{ $template->hasGuidebookFile() ? 'PDF tersimpan. Pilih berkas baru untuk menggantinya.' : 'Berkas sebelumnya tidak ditemukan. Unggah kembali PDF agar panduan bisa dibuka.' }}</span>
                @endif
                @error('guidebook')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>
        </section>

        <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-xl font-bold text-amerta-navy">Field yang diminta</h2>
                    <p class="mt-1 text-sm text-amerta-muted">Susun label, tipe isian, petunjuk, dan apakah field wajib diisi.</p>
                </div>
                <button type="button" id="add-field" class="rounded-lg border border-amerta-border px-3 py-2 text-sm font-semibold text-amerta-navy transition hover:bg-amerta-surface">Tambah field</button>
            </div>
            @error('fields')<p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror
            <div id="field-list" class="space-y-4">
                @foreach ($templateFields as $index => $field)
                    <div class="field-row space-y-4 rounded-lg border border-amerta-border bg-amerta-surface p-4">
                        @if (!empty($field['id_kolom_kustom']))
                            <input type="hidden" name="fields[{{ $index }}][id_kolom_kustom]" value="{{ $field['id_kolom_kustom'] }}">
                        @endif
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                                <span>Label field</span>
                                <input name="fields[{{ $index }}][nama_kolom]" value="{{ $field['nama_kolom'] ?? '' }}" maxlength="150" required placeholder="Contoh: Nama lengkap" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                                @error("fields.{$index}.nama_kolom")<span class="block text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                                <span>Tipe isian</span>
                                <select name="fields[{{ $index }}][tipe_masukan]" class="field-type w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                                    @foreach (['text' => 'Teks', 'textarea' => 'Teks panjang', 'number' => 'Angka', 'email' => 'Email', 'date' => 'Tanggal', 'select' => 'Pilihan', 'file' => 'Unggah berkas'] as $type => $label)
                                        <option value="{{ $type }}" @selected(($field['tipe_masukan'] ?? 'text') === $type)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error("fields.{$index}.tipe_masukan")<span class="block text-red-600">{{ $message }}</span>@enderror
                            </label>
                            <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                                <span>Petunjuk / placeholder</span>
                                <input name="fields[{{ $index }}][petunjuk]" value="{{ $field['petunjuk'] ?? '' }}" maxlength="255" placeholder="Contoh: sesuai KTM" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                            </label>
                            <label class="space-y-1 text-xs font-semibold text-amerta-muted">
                                <span>Aturan validasi <span class="font-normal">(opsional)</span></span>
                                <input name="fields[{{ $index }}][aturan_validasi]" value="{{ $field['aturan_validasi'] ?? '' }}" maxlength="255" placeholder="Contoh: maksimal 50 karakter" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">
                            </label>
                        </div>

                        <div class="field-options {{ ($field['tipe_masukan'] ?? 'text') === 'select' ? '' : 'hidden' }}">
                            <label class="block space-y-1 text-xs font-semibold text-amerta-muted">
                                <span>Opsi pilihan <span class="font-normal">(satu opsi per baris)</span></span>
                                <textarea name="fields[{{ $index }}][opsi_pilihan_text]" rows="3" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy">{{ $field['opsi_pilihan_text'] ?? '' }}</textarea>
                                @error("fields.{$index}.opsi_pilihan_text")<span class="block text-red-600">{{ $message }}</span>@enderror
                            </label>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-amerta-border pt-3">
                            <label class="flex items-center gap-2 text-sm font-medium text-amerta-navy">
                                <input type="checkbox" name="fields[{{ $index }}][wajib]" value="1" @checked((bool) ($field['wajib'] ?? false)) class="rounded border-amerta-border text-amerta-primary focus:ring-emerald-500/20">
                                Wajib diisi
                            </label>
                            <button type="button" class="remove-field text-sm font-semibold text-red-600 hover:underline">Hapus field</button>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <x-button href="{{ route('admin.template-kustom.index') }}" variant="secondary">Batal</x-button>
            <x-button type="submit">{{ $isEditing ? 'Simpan perubahan' : 'Simpan template' }}</x-button>
        </div>
    </form>

    <template id="field-template">
        <div class="field-row space-y-4 rounded-lg border border-amerta-border bg-amerta-surface p-4">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Label field</span><input data-name="nama_kolom" maxlength="150" required placeholder="Contoh: Nama lengkap" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></label>
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Tipe isian</span><select data-name="tipe_masukan" class="field-type w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"><option value="text">Teks</option><option value="textarea">Teks panjang</option><option value="number">Angka</option><option value="email">Email</option><option value="date">Tanggal</option><option value="select">Pilihan</option><option value="file">Unggah berkas</option></select></label>
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Petunjuk / placeholder</span><input data-name="petunjuk" maxlength="255" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></label>
                <label class="space-y-1 text-xs font-semibold text-amerta-muted"><span>Aturan validasi</span><input data-name="aturan_validasi" maxlength="255" placeholder="Opsional" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></label>
            </div>
            <div class="field-options hidden"><label class="block space-y-1 text-xs font-semibold text-amerta-muted"><span>Opsi pilihan (satu opsi per baris)</span><textarea data-name="opsi_pilihan_text" rows="3" class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm font-normal text-amerta-navy"></textarea></label></div>
            <div class="flex items-center justify-between border-t border-amerta-border pt-3"><label class="flex items-center gap-2 text-sm font-medium text-amerta-navy"><input type="checkbox" data-name="wajib" value="1" class="rounded border-amerta-border text-amerta-primary"><span>Wajib diisi</span></label><button type="button" class="remove-field text-sm font-semibold text-red-600 hover:underline">Hapus field</button></div>
        </div>
    </template>

    <script>
        (() => {
            const list = document.getElementById('field-list');
            const addButton = document.getElementById('add-field');
            const template = document.getElementById('field-template');
            if (!list || !addButton || !template) return;

            let index = {{ count($templateFields) }};
            const configureRow = (row, rowIndex) => {
                row.querySelectorAll('[data-name]').forEach((input) => {
                    input.name = `fields[${rowIndex}][${input.dataset.name}]`;
                });
                const selector = row.querySelector('.field-type');
                const options = row.querySelector('.field-options');
                const updateOptionsVisibility = () => options.classList.toggle('hidden', selector.value !== 'select');
                selector.addEventListener('change', updateOptionsVisibility);
                updateOptionsVisibility();
            };

            list.querySelectorAll('.field-row').forEach((row, rowIndex) => configureRow(row, rowIndex));
            addButton.addEventListener('click', () => {
                const row = template.content.firstElementChild.cloneNode(true);
                configureRow(row, index++);
                list.appendChild(row);
            });
            list.addEventListener('click', (event) => {
                if (event.target.closest('.remove-field')) event.target.closest('.field-row').remove();
            });
        })();
    </script>
</x-admin-layout>
