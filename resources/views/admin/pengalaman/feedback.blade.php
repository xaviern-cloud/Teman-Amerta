<x-admin-layout>
    <x-slot name="header">Feedback layanan</x-slot>
    <div class="space-y-5">
        @include('admin.pengalaman.nav')
        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-amerta-border bg-white p-4">
            @include('admin.pengalaman.filters', ['statusLabels' => ['SUBMITTED' => 'Terkirim', 'REVIEWED' => 'Ditinjau', 'RESOLVED' => 'Ditindaklanjuti']])
        </form>
        @forelse ($feedback as $entry)
            <article class="space-y-3 rounded-xl border border-amerta-border bg-white p-4">
                <a class="font-bold text-amerta-primary hover:underline" href="{{ route('admin.pesanan.show', $entry->pesanan) }}">{{ $entry->pesanan->kode_pesanan }}</a>
                <p class="text-sm">{{ $entry->pesanan->pengguna->nama }} · {{ $entry->rating }}/5 · {{ $entry->created_at->timezone('Asia/Jakarta')->format('d M Y') }} · {{ ['SUBMITTED' => 'Terkirim', 'REVIEWED' => 'Ditinjau', 'RESOLVED' => 'Ditindaklanjuti'][$entry->status] }}</p>
                <details class="space-y-3">
                    <summary class="cursor-pointer text-sm font-semibold">Baca feedback dan tindak lanjuti</summary>
                    @foreach ($entry->aspek ?? [] as $key => $rating)
                        <p class="text-sm">{{ \App\Models\FeedbackLayanan::ASPEK[$key] }} · {{ $rating }}/5</p>
                    @endforeach
                    @foreach (['pengalaman' => 'Pengalaman', 'kritik' => 'Kritik', 'saran' => 'Saran'] as $field => $label)
                        @if ($entry->{$field})<div><p class="text-sm font-semibold">{{ $label }}</p><p class="whitespace-pre-line break-words text-sm">{{ $entry->{$field} }}</p></div>@endif
                    @endforeach
                    <form method="POST" action="{{ route('admin.pengalaman.update-feedback', $entry) }}" class="grid gap-3 sm:max-w-lg">
                        @csrf
                        @method('PATCH')
                        <label class="grid gap-1 text-sm">Status
                            <select name="status" class="account-input">
                                <option value="REVIEWED">Ditinjau</option>
                                <option value="RESOLVED" @selected($entry->status === 'RESOLVED')>Ditindaklanjuti</option>
                            </select>
                        </label>
                        <label class="grid gap-1 text-sm">Tanggapan untuk pelanggan (opsional)
                            <textarea name="tanggapan" class="account-input" rows="2" maxlength="1000">{{ $entry->tanggapan }}</textarea>
                        </label>
                        <x-button type="submit">Simpan tindak lanjut</x-button>
                    </form>
                </details>
            </article>
        @empty
            <p class="rounded-xl bg-white p-4">Tidak ada feedback yang sesuai.</p>
        @endforelse
        {{ $feedback->links() }}
    </div>
</x-admin-layout>
