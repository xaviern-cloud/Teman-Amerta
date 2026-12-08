@php($oldProducts = old('products'))

<x-admin-layout>
    <x-slot name="title">{{ $isEditing ? 'Edit Batch' : 'Buat Batch' }} - TemanAmerta</x-slot>
    <x-slot name="header">{{ $isEditing ? 'Edit batch pre-order' : 'Buat batch pre-order' }}</x-slot>

    <form action="{{ $formAction }}" method="POST" class="mx-auto max-w-4xl space-y-6">
        @csrf
        @if ($isEditing)
            @method('PUT')
        @endif

        <section class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div>
                <h1 class="font-display text-xl font-bold text-amerta-navy">Periode batch</h1>
                <p class="mt-1 text-sm text-amerta-muted">Pilih periode dan status yang mengatur ketersediaan pre-order.</p>
            </div>

            <label class="block space-y-1.5 text-sm font-medium text-amerta-navy">
                <span>Nama batch <span class="text-red-600">*</span></span>
                <input name="nama" value="{{ old('nama', $batch->nama) }}" maxlength="150" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                @error('nama')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <div class="grid gap-4 sm:grid-cols-3">
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Tanggal mulai <span class="text-red-600">*</span></span>
                    <input type="date" name="tanggal_mulai" value="{{ old('tanggal_mulai', $batch->tanggal_mulai ? substr((string) $batch->tanggal_mulai, 0, 10) : '') }}" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                    @error('tanggal_mulai')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Tanggal selesai <span class="text-red-600">*</span></span>
                    <input type="date" name="tanggal_selesai" value="{{ old('tanggal_selesai', $batch->tanggal_selesai ? substr((string) $batch->tanggal_selesai, 0, 10) : '') }}" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                    @error('tanggal_selesai')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                    <span>Status</span>
                    <select name="status" required class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-[#10B9811F]">
                        @foreach (['UPCOMING' => 'Akan datang', 'ACTIVE' => 'Aktif', 'CLOSED' => 'Ditutup'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $batch->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5 shadow-neo-sm sm:p-6">
            <div>
                <h2 class="font-display text-xl font-bold text-amerta-navy">Produk dan kuota</h2>
                <p class="mt-1 text-sm text-amerta-muted">Pilih produk yang masuk batch dan atur kuota masing-masing.</p>
            </div>
            @error('products')<p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p>@enderror

            <div class="divide-y divide-amerta-border rounded-lg border border-amerta-border">
                @forelse ($produkList as $product)
                    @php($pivot = $selectedProducts->get($product->id_produk))
                    <div class="grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_8rem_9rem] sm:items-center">
                        <label class="flex items-start gap-3">
                            <input type="checkbox" name="products[{{ $product->id_produk }}][included]" value="1" @checked(is_array($oldProducts) ? isset($oldProducts[$product->id_produk]['included']) : $pivot !== null) class="mt-1 rounded border-amerta-border text-amerta-primary focus:ring-emerald-500/20">
                            <span>
                                <span class="block text-sm font-semibold text-amerta-navy">{{ $product->nama }}</span>
                                <span class="mt-0.5 block text-xs text-amerta-muted">{{ $product->kategori?->nama ?? 'Tanpa kategori' }}</span>
                            </span>
                        </label>
                        <label class="space-y-1 text-xs font-medium text-amerta-muted">
                            <span>Kuota unit</span>
                            <input type="number" name="products[{{ $product->id_produk }}][kuota]" value="{{ old("products.{$product->id_produk}.kuota", $pivot->kuota ?? 100) }}" min="1" class="w-full rounded-lg border border-amerta-border bg-amerta-surface px-3 py-2 text-sm text-amerta-navy">
                            @error("products.{$product->id_produk}.kuota")<span class="block text-xs text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="flex items-center gap-2 text-sm font-medium text-amerta-navy">
                            <input type="checkbox" name="products[{{ $product->id_produk }}][ketersediaan]" value="1" @checked(old("products.{$product->id_produk}.ketersediaan", $pivot?->ketersediaan ?? true)) class="rounded border-amerta-border text-amerta-primary focus:ring-emerald-500/20">
                            Tersedia
                        </label>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-amerta-muted">Belum ada produk aktif. Aktifkan atau buat produk terlebih dahulu.</p>
                @endforelse
            </div>
        </section>

        <div class="flex justify-end gap-3">
            <x-button href="{{ route('admin.batch.index') }}" variant="secondary">Batal</x-button>
            <x-button type="submit">{{ $isEditing ? 'Simpan perubahan' : 'Buat batch' }}</x-button>
        </div>
    </form>
</x-admin-layout>
