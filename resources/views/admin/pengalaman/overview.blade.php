<x-admin-layout>
    <x-slot name="header">Pengalaman pelanggan</x-slot>
    <div class="space-y-5">
        @include('admin.pengalaman.nav')
        <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($metrics as $label => $value)
                <div class="rounded-xl border border-amerta-border bg-white p-4">
                    <dt class="text-sm">{{ $label }}</dt>
                    <dd class="mt-1 font-display text-2xl font-bold">{{ $value === null ? '—' : number_format($value, str_starts_with($label, 'Rata-rata') ? 1 : 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="grid gap-4 lg:grid-cols-2">
            <section class="space-y-3 rounded-xl border border-amerta-border bg-white p-5">
                <h2 class="font-display text-lg font-bold">Distribusi rating produk publik</h2>
                <x-rating-distribution :distribution="$distribution" :total="$distribution->sum()" />
            </section>
            <section class="space-y-3 rounded-xl border border-amerta-border bg-white p-5">
                <h2 class="font-display text-lg font-bold">Feedback layanan terbaru</h2>
                @forelse ($recent as $entry)
                    <p class="text-sm">{{ $entry->pesanan->kode_pesanan }} · {{ $entry->rating }}/5 · {{ $entry->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</p>
                @empty
                    <p class="text-sm">Belum ada feedback layanan.</p>
                @endforelse
                <a class="text-sm font-semibold text-amerta-primary hover:underline" href="{{ route('admin.pengalaman.feedback') }}">Kelola feedback</a>
            </section>
            @foreach ($rankings as $label => $products)
                <section class="space-y-3 rounded-xl border border-amerta-border bg-white p-5">
                    <h2 class="font-display text-lg font-bold">{{ $label }}</h2>
                    @forelse ($products as $product)
                        <p class="text-sm">{{ $product->nama }} · {{ number_format($product->review_avg, 1, ',', '.') }}/5 · {{ $product->review_count }} ulasan</p>
                    @empty
                        <p class="text-sm">Belum ada produk dengan sekurangnya tiga ulasan publik.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    </div>
</x-admin-layout>
