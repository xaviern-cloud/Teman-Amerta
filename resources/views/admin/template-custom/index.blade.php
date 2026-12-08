<x-admin-layout>
    <x-slot name="title">Template Kustom - TemanAmerta</x-slot>
    <x-slot name="header">Template kustom</x-slot>

    <x-admin-import-actions module="template" label="Impor template kustom" />
    <x-admin-import-actions module="kolom" label="Impor kolom kustom" />

    <div class="space-y-5">
        @if (session('success'))
            <div class="rounded-lg bg-emerald-50 p-4 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ session('error') }}</div>
        @endif

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-amerta-navy">Form kustom produk</h1>
                <p class="mt-1 text-sm text-amerta-muted">Atur pertanyaan dan dokumen yang diperlukan untuk setiap produk.</p>
            </div>
            <x-button href="{{ route('admin.template-kustom.create') }}">Buat template</x-button>
        </div>

        <section class="overflow-hidden rounded-xl border border-amerta-border bg-white shadow-neo-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="bg-amerta-surface text-xs uppercase tracking-wide text-amerta-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Template</th>
                            <th class="px-5 py-3 font-semibold">Produk</th>
                            <th class="px-5 py-3 font-semibold">Cakupan</th>
                            <th class="px-5 py-3 font-semibold">Field</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-amerta-border">
                        @forelse ($templateList as $template)
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-amerta-navy">{{ $template->nama_template }}</p>
                                    <p class="mt-0.5 text-xs text-amerta-muted">{{ $template->jenis_template }} · {{ $template->tahun }}</p>
                                </td>
                                <td class="px-5 py-4 text-amerta-secondary-text">{{ $template->produk?->nama ?? 'Produk dihapus' }}</td>
                                <td class="px-5 py-4 text-amerta-secondary-text">{{ $template->fakultas ?: 'Umum' }}</td>
                                <td class="px-5 py-4 text-amerta-secondary-text">{{ $template->kolom_kustom_count }}</td>
                                <td class="px-5 py-4">
                                    <span @class([
                                        'rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-50 text-emerald-700' => $template->status === 'AKTIF',
                                        'bg-amerta-surface text-amerta-muted' => $template->status !== 'AKTIF',
                                    ])>{{ $template->status === 'AKTIF' ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('admin.template-kustom.edit', $template) }}" class="font-semibold text-amerta-primary hover:underline">Edit</a>
                                        <form action="{{ route('admin.template-kustom.destroy', $template) }}" method="POST" onsubmit="return confirm('Hapus template ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="font-semibold text-red-600 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-12 text-center text-amerta-muted">Belum ada template kustom.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($templateList->hasPages())
                <div class="border-t border-amerta-border px-5 py-3">{{ $templateList->links() }}</div>
            @endif
        </section>
    </div>
</x-admin-layout>
