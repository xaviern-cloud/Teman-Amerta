<x-layouts.app title="Feedback layanan · TemanAmerta">
    <section class="mx-auto max-w-4xl space-y-5">
        <h1 class="font-display text-3xl font-bold">Feedback layanan saya</h1>
        <x-button href="{{ route('orders.mine') }}">Pesanan saya</x-button>
        @forelse ($feedback as $entry)
            <article class="space-y-2 rounded-xl border border-amerta-border bg-amerta-surface p-5">
                <a href="{{ route('orders.mine.show', $entry->pesanan) }}#feedback-layanan" class="font-semibold text-amerta-primary hover:underline">{{ $entry->pesanan->kode_pesanan }}</a>
                <p class="text-sm">{{ $entry->rating }} / 5 · {{ $entry->created_at->timezone('Asia/Jakarta')->format('d M Y') }} · {{ ['SUBMITTED' => 'Terkirim', 'REVIEWED' => 'Ditinjau', 'RESOLVED' => 'Ditindaklanjuti'][$entry->status] }}</p>
                @foreach (['pengalaman' => 'Pengalaman', 'kritik' => 'Kritik', 'saran' => 'Saran', 'tanggapan' => 'Tanggapan admin'] as $field => $label)
                    @if ($entry->{$field})<div><p class="text-sm font-semibold">{{ $label }}</p><p class="whitespace-pre-line break-words text-sm">{{ $entry->{$field} }}</p></div>@endif
                @endforeach
            </article>
        @empty
            <p class="rounded-xl bg-amerta-surface p-5">Belum ada feedback. Kamu dapat mengirimkannya melalui halaman detail pesanan yang sudah selesai.</p>
        @endforelse
        {{ $feedback->links() }}
    </section>
</x-layouts.app>
