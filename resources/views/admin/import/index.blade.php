<x-admin-layout>
    <x-slot name="title">Impor data - TemanAmerta</x-slot>
    <x-slot name="header">Impor data</x-slot>

    <div class="space-y-5">
        @if (session('success'))<p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('success') }}</p>@endif
        @if (session('import_error'))<p role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">{{ session('import_error') }}</p>@endif
        @if ($errors->any())
            <ul role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
                @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif
        <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5">
            <form method="GET" action="{{ route('admin.import.index') }}" class="flex flex-wrap items-end gap-3">
                <label class="grid gap-1 text-sm font-semibold">Jenis data
                    <select name="modul" class="rounded-lg border-amerta-border">
                        @foreach ($modules as $key => $label)<option value="{{ $key }}" @selected($key === $module)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <x-button type="submit">Pilih modul</x-button>
            </form>
            <h2 class="text-lg font-bold">{{ $modules[$module] }}</h2>
            <div class="flex flex-wrap gap-3">
                <x-button href="{{ route('admin.import.download', [$module, 'xlsx']) }}">Unduh template Excel</x-button>
                <x-button href="{{ route('admin.import.download', [$module, 'csv']) }}">Unduh template CSV</x-button>
                <a class="self-center text-sm underline" href="#panduan-impor">Buka panduan</a>
            </div>
            <form method="POST" action="{{ route('admin.import.upload') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="modul" value="{{ $module }}">
                <label class="grid min-w-0 gap-1 text-sm font-semibold">File CSV atau XLSX
                    <input class="max-w-full rounded-lg border border-amerta-border p-2" required type="file" name="berkas" accept=".csv,.xlsx" aria-describedby="batas-impor">
                </label>
                <x-button type="submit">Buat preview</x-button>
            </form>
            <p id="batas-impor" class="text-sm text-amerta-muted">Maksimal 2 MB dan 300 baris. Preview berlaku 30 menit. Data berubah setelah konfirmasi.</p>
        </section>
        <section id="panduan-impor" class="space-y-3 rounded-xl border border-amerta-border bg-white p-5">
            <h2 class="text-lg font-bold">Panduan pengisian</h2>
            <p class="text-sm">Di Excel atau Google Sheets, buka template XLSX dan isi tab Data Import. Cek tab Referensi Data untuk kode. Pertahankan header, gunakan nilai tanpa formula, lalu unduh sebagai XLSX atau CSV UTF-8.</p>
            <ul class="list-disc space-y-1 pl-5 text-sm">
                @foreach ($guidance as $line)<li>{{ $line }}</li>@endforeach
            </ul>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b"><th class="p-2">Kolom</th><th class="p-2">Aturan</th><th class="p-2">Contoh</th></tr></thead>
                    <tbody>
                        @foreach ($fields as $column => [$rules, $example])
                            <tr class="border-b"><th scope="row" class="p-2">{{ $column }}</th><td class="p-2">{{ str_replace('|', ' · ', $rules) }}</td><td class="p-2">{{ $example }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
        <section class="space-y-3 rounded-xl border border-amerta-border bg-white p-5">
            <h2 class="text-lg font-bold">Riwayat impor</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b">@foreach (['Waktu', 'Admin', 'Modul', 'File', 'Strategi', 'Status', 'Berhasil', 'Gagal', 'Dilewati', 'Masalah'] as $heading)<th class="p-2">{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse ($history as $entry)
                            <tr class="border-b"><td class="whitespace-nowrap p-2">{{ $entry->created_at }}</td><td class="p-2">{{ $entry->admin ?? '—' }}</td><td class="p-2">{{ $modules[$entry->modul] }}</td><td class="break-all p-2">{{ $entry->nama_file }}</td><td class="p-2">{{ ucfirst($entry->strategi) }}</td><td class="p-2">{{ $entry->status }}</td><td class="p-2">{{ $entry->berhasil }}</td><td class="p-2">{{ $entry->gagal }}</td><td class="p-2">{{ $entry->dilewati }}</td><td class="p-2">{{ $entry->ringkasan_error ?? '—' }}</td></tr>
                        @empty
                            <tr><td colspan="10" class="p-2 text-amerta-muted">Belum ada impor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $history->links() }}
        </section>
    </div>
</x-admin-layout>
