<x-admin-layout>
    <x-slot name="title">Analitik Produk - TemanAmerta</x-slot>
    <x-slot name="header">Analitik Produk</x-slot>

    <div class="space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <x-button href="{{ route('admin.produk.index') }}">Kembali ke produk</x-button>
            <form class="flex flex-wrap items-end gap-3" method="GET" action="{{ route('admin.produk.analytics') }}">
                <label class="grid gap-1 text-sm font-semibold">
                    Periode
                    <select name="periode" class="rounded-lg border-amerta-border text-sm">
                        @foreach (['7' => '7 hari', '30' => '30 hari', 'semua' => 'Semua waktu'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) $value === $period)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <x-button type="submit">Terapkan</x-button>
            </form>
        </div>

        <dl class="grid gap-4 sm:grid-cols-3">
            @foreach ($metrics as $label => $total)
                <div class="rounded-xl border border-amerta-border bg-white p-5">
                    <dt class="text-sm font-semibold text-amerta-secondary-text">{{ $label }}</dt>
                    <dd class="mt-2 font-display text-3xl font-bold">{{ number_format((int) $total, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>

        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($rankings as $label => $entries)
                <section class="rounded-xl border border-amerta-border bg-white p-5">
                    <h2 class="font-display text-lg font-bold">{{ $label }}</h2>
                    @if ($entries->isEmpty())
                        <p class="mt-3 text-sm text-amerta-secondary-text">Belum ada data untuk periode ini.</p>
                    @else
                        <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm">
                            @foreach ($entries as $entry)
                                <li class="border-b border-amerta-border pb-2">
                                    <span class="flex items-start justify-between gap-3">
                                        <span class="min-w-0 break-words">{{ $entry->nama }}</span>
                                        <strong>{{ number_format((int) $entry->total, 0, ',', '.') }}</strong>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endforeach
        </div>
        <p class="text-sm text-amerta-secondary-text">Penjualan dihitung dari pesanan selesai dengan pembayaran terverifikasi. Data tampilan dan keranjang tersedia sejak pencatatan diaktifkan.</p>
    </div>
</x-admin-layout>
