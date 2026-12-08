<x-admin-layout>
    <x-slot name="title">Preview impor - TemanAmerta</x-slot>
    <x-slot name="header">Preview impor {{ $modules[$preview['module']] }}</x-slot>

    <div class="space-y-5" x-data="{ strategy: @js(old('strategi', 'baru')) }">
        @php
            $labels = ['new' => 'Baru', 'update' => 'Sudah ada', 'duplicate' => 'Duplikat di file', 'invalid' => 'Tidak valid'];
            $invalid = ($counts['invalid'] ?? 0) > 0;
            $duplicates = ($counts['duplicate'] ?? 0) > 0;
            $existing = ($counts['update'] ?? 0) > 0;
        @endphp
        @if ($errors->any())
            <ul role="alert" class="rounded-lg bg-red-50 p-4 text-red-800">
                @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif
        <section class="space-y-4 rounded-xl border border-amerta-border bg-white p-5">
            <p class="break-all text-sm font-semibold">{{ $preview['name'] }} · {{ count($preview['plan']) }} baris</p>
            <dl class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                @foreach ($labels as $key => $label)
                    <div class="rounded-lg bg-amerta-surface p-3"><dt>{{ $label }}</dt><dd class="font-bold">{{ $counts[$key] ?? 0 }}</dd></div>
                @endforeach
            </dl>
            <div class="flex flex-wrap gap-3">
                <x-button href="{{ route('admin.import.index', ['modul' => $preview['module']]) }}">Kembali ke impor</x-button>
                <x-button href="{{ route('admin.import.errors', $token) }}">Unduh laporan baris bermasalah</x-button>
            </div>
            <form method="POST" action="{{ route('admin.import.confirm', $token) }}" class="space-y-3 border-t border-amerta-border pt-4">
                @csrf
                <label class="grid max-w-sm gap-1 text-sm font-semibold">Penanganan duplikat
                    <select name="strategi" x-model="strategy" class="rounded-lg border-amerta-border">
                        <option value="baru" @selected(old('strategi', 'baru') === 'baru')>Buat data baru saja (default)</option>
                        <option value="lewati" @selected(old('strategi') === 'lewati')>Lewati data lama dan pengulangan di file</option>
                        <option value="perbarui" @selected(old('strategi') === 'perbarui')>Buat baru dan perbarui data lama</option>
                    </select>
                </label>
                <p x-show="strategy === 'baru'" class="text-sm">Impor berhenti jika ada identitas yang sudah terdaftar atau berulang di file.</p>
                <p x-cloak x-show="strategy === 'lewati'" class="text-sm">Baris valid pertama dengan identitas baru disimpan. Baris lama dan pengulangan dilewati.</p>
                <p x-cloak x-show="strategy === 'perbarui'" class="text-sm">Identitas yang sudah terdaftar akan diperbarui. Pengulangan di file menghentikan impor.</p>
                @if ($invalid)<p class="text-sm text-red-800">Perbaiki semua baris tidak valid dan unggah ulang.</p>@endif
                <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="konfirmasi" value="1" required class="mt-1"> Saya sudah memeriksa preview dan menyetujui strategi ini.</label>
                <x-button type="submit" x-bind:disabled="@js($invalid) || (strategy === 'baru' && @js($existing || $duplicates)) || (strategy === 'perbarui' && @js($duplicates))">Konfirmasi impor</x-button>
            </form>
        </section>
        <section class="overflow-x-auto rounded-xl border border-amerta-border bg-white p-5">
            <table class="w-full text-left text-sm">
                <thead><tr class="border-b"><th class="p-2">Baris</th><th class="p-2">Status</th><th class="p-2">Masalah</th><th class="p-2">Nilai dari file</th></tr></thead>
                <tbody>
                    @foreach ($preview['plan'] as $row)
                        <tr class="border-b align-top">
                            <th scope="row" class="p-2">{{ $row['line'] }}</th>
                            <td class="p-2">
                                <span x-show="strategy !== 'lewati' || @js(!in_array($row['status'], ['update', 'duplicate'], true))">{{ $labels[$row['status']] }}</span>
                                @if (in_array($row['status'], ['update', 'duplicate'], true))<span x-cloak x-show="strategy === 'lewati'">Dilewati</span>@endif
                            </td>
                            <td class="p-2">{{ $row['issues'] ? implode(' · ', $row['issues']) : '—' }}</td>
                            <td class="p-2"><details><summary class="cursor-pointer">Lihat nilai</summary>
                                <dl class="space-y-1 break-words">
                                    @foreach ($preview['rows'][$loop->index]['values'] as $column => $value)
                                        <div><dt class="inline font-semibold">{{ $column }}</dt> <dd class="inline">{{ $value ?? '—' }}</dd></div>
                                    @endforeach
                                </dl>
                            </details></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
</x-admin-layout>
