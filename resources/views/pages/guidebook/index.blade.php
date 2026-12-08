<x-layouts.app title="Panduan fakultas · TemanAmerta">
    <div class="mx-auto max-w-5xl space-y-8">
        <header class="space-y-2">
            <h1 class="anim-text-flow font-display text-3xl font-bold text-amerta-navy sm:text-4xl">Panduan fakultas</h1>
            @if ($groups->isNotEmpty())
                <p class="text-amerta-secondary-text">Buka panduan panitia sesuai fakultas dan tahun kegiatanmu.</p>
            @endif
        </header>

        @forelse ($groups as $faculty => $guides)
            <section class="space-y-3">
                <h2 class="break-words font-display text-xl font-bold">{{ $faculty }}</h2>
                <ul class="divide-y divide-amerta-border rounded-xl border border-amerta-border bg-amerta-surface" data-stagger-grid>
                    @foreach ($guides as $guide)
                        <li class="interactive-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                            <div class="min-w-0 space-y-1">
                                <h3 class="break-words font-semibold">{{ $guide->nama_template }}</h3>
                                <p class="text-sm text-amerta-secondary-text">{{ $guide->tahun }} · <a class="underline underline-offset-2" href="{{ route('pages.catalog.show', $guide->produk) }}">{{ $guide->produk->nama }}</a></p>
                            </div>
                            <x-button href="{{ route('guidebooks.show', $guide) }}" class="shrink-0" aria-label="Buka PDF {{ $guide->nama_template }}">Buka PDF</x-button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <section class="space-y-3 rounded-xl border border-amerta-border bg-amerta-surface p-6 sm:p-8">
                <h2 class="font-display text-xl font-bold">Panduan belum tersedia</h2>
                <p class="text-sm text-amerta-secondary-text">Dokumen akan muncul di sini setelah diterbitkan oleh panitia.</p>
                <x-button href="{{ route('pages.catalog.index') }}" variant="secondary">Lihat katalog</x-button>
            </section>
        @endforelse
    </div>
</x-layouts.app>
