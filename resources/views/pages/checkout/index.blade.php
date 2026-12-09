<x-layouts.app title="Checkout - TemanAmerta">
    <section class="mx-auto max-w-6xl space-y-6">
        <x-shopping-header :checkout="true">Konfirmasi pesanan</x-shopping-header>

        @if ($errors->any())
            <div class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">
                <p class="font-semibold">Periksa kembali informasi berikut:</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach ($errors->getMessages() as $key => $messages)
                        <li>
                            @if (str_starts_with($key, 'custom.'))
                                <a href="#{{ str_replace('.', '-', $key) }}" class="font-semibold underline">{{ $messages[0] }}</a>
                            @else
                                {{ $messages[0] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('checkout.store') }}" method="POST" enctype="multipart/form-data" class="shopping-layout">
            @csrf
            <div class="min-w-0 space-y-4">
                @foreach ($cart->itemKeranjang as $item)
                    @php
                        $product = $item->batchProduk->produk;
                        $template = $item->templateKustom;
                        $price = (float) ($item->varian?->harga ?? $product->harga_dasar ?? 0);
                    @endphp
                    <article class="space-y-5 rounded-xl border border-amerta-border bg-white p-5 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-bold leading-snug tracking-tight text-amerta-navy">{{ $product->nama }}{{ $item->varian ? ' · ' . $item->varian->nama : '' }}</h2>
                                <p class="mt-1 text-sm text-amerta-muted">{{ $item->jumlah }} unit &times; Rp {{ number_format($price, 0, ',', '.') }}</p>
                            </div>
                            <strong class="text-sm text-amerta-navy">Rp {{ number_format($price * $item->jumlah, 0, ',', '.') }}</strong>
                        </div>

                        @if ($template && $template->kolomKustom->isNotEmpty())
                            <div class="space-y-4 border-t border-amerta-border pt-5">
                                <div>
                                    <h3 class="text-sm font-semibold text-amerta-navy">{{ $template->nama_template }}</h3>
                                    <p class="mt-1 text-xs text-amerta-muted">Lengkapi data berikut untuk tiap unit produk.</p>
                                </div>
                                @foreach (range(1, $item->jumlah) as $unit)
                                    <fieldset class="space-y-4 rounded-lg border border-amerta-border bg-amerta-surface p-4">
                                        <legend class="px-1 text-sm font-semibold text-amerta-navy">Unit {{ $unit }}</legend>
                                        <div class="grid gap-4 sm:grid-cols-2">
                                            @foreach ($template->kolomKustom as $field)
                                                @php
                                                    $fieldName = "custom[{$item->id_item_keranjang}][{$unit}][{$field->id_kolom_kustom}]";
                                                    $key = "custom.{$item->id_item_keranjang}.{$unit}.{$field->id_kolom_kustom}";
                                                    $inputId = str_replace('.', '-', $key);
                                                @endphp
                                                <label class="space-y-1.5 text-sm font-medium text-amerta-navy">
                                                    <span>{{ $field->nama_kolom }} @if ($field->wajib)<span class="text-red-600">*</span>@endif</span>
                                                    @if ($field->tipe_masukan === 'textarea')
                                                        <textarea id="{{ $inputId }}" name="{{ $fieldName }}" @if($errors->has($key)) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif rows="3" placeholder="{{ $field->petunjuk }}" @required($field->wajib) class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-amerta-primary/40">{{ old($key) }}</textarea>
                                                    @elseif ($field->tipe_masukan === 'select')
                                                        <select id="{{ $inputId }}" name="{{ $fieldName }}" @if($errors->has($key)) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif @required($field->wajib) class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-amerta-primary/40">
                                                            <option value="">{{ $field->petunjuk ?: 'Pilih opsi' }}</option>
                                                            @foreach ($field->opsi_pilihan ?? [] as $option)<option value="{{ $option }}" @selected((string) old($key) === (string) $option)>{{ $option }}</option>@endforeach
                                                        </select>
                                                    @elseif ($field->tipe_masukan === 'file')
                                                        <input type="file" id="{{ $inputId }}" name="{{ $fieldName }}" @if($errors->has($key)) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif accept=".pdf,.jpg,.jpeg,.png" @required($field->wajib) class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2 text-sm file:mr-3 file:rounded-md file:border-0 file:bg-amerta-primary file:px-3 file:py-2 file:font-semibold file:text-white">
                                                    @else
                                                        <input type="{{ in_array($field->tipe_masukan, ['text', 'number', 'email', 'date'], true) ? $field->tipe_masukan : 'text' }}" id="{{ $inputId }}" name="{{ $fieldName }}" @if($errors->has($key)) aria-invalid="true" aria-describedby="{{ $inputId }}-error" @endif value="{{ old($key) }}" placeholder="{{ $field->petunjuk }}" @required($field->wajib) class="w-full rounded-lg border border-amerta-border bg-white px-3 py-2.5 focus:border-amerta-primary focus:outline-none focus:ring-[3px] focus:ring-amerta-primary/40">
                                                    @endif
                                                    @if ($field->tipe_masukan === 'file')<span class="block text-xs text-amerta-secondary-text">PDF, JPG, atau PNG, maksimal 5 MB. Foto/berkas disimpan secara privat dan hanya digunakan untuk kebutuhan produksi pesananmu.</span>@endif
                                                    @error($key)<span id="{{ $inputId }}-error" class="block text-xs text-red-700">{{ $message }}</span>@enderror
                                                    @if ($field->aturan_validasi)<span class="block text-xs font-normal text-amerta-muted">{{ $field->aturan_validasi }}</span>@endif
                                                </label>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <aside class="shopping-summary">
                <x-shopping-total label="Total pembayaran" :amount="$total" :units="$cart->itemKeranjang->sum('jumlah')" />
                <div class="space-y-4 p-5 sm:p-6">
                    @if ($destination)
                        <div class="rounded-lg border border-amerta-border bg-amerta-surface p-3.5 text-sm">
                            <p class="text-xs font-semibold uppercase tracking-wide text-amerta-muted">Tujuan pembayaran</p>
                            <p class="mt-1 font-semibold text-amerta-navy">{{ $destination['bank'] }} · {{ $destination['account'] }}</p>
                            <p class="text-xs text-amerta-secondary-text">a.n. {{ $destination['recipient'] }}</p>
                        </div>
                        <p class="text-sm leading-relaxed text-amerta-secondary-text">Stok dicadangkan selama {{ config('payment.minutes') }} menit. Kirim bukti sebelum batas waktu.</p>
                        @if ($destination['demo'])<p class="rounded-lg bg-amerta-soft px-4 py-3 text-sm font-semibold text-amerta-primary">Simulasi pembayaran · Jangan transfer uang.</p>@endif
                        <x-button type="submit" class="w-full" x-motion-magnetic>Cadangkan stok dan lanjut bayar</x-button>
                    @else
                        <p class="rounded-lg bg-white p-3 text-sm">Pembayaran belum dibuka oleh panitia.</p>
                    @endif
                    <a href="{{ route('cart.index') }}" class="shopping-back">Kembali ke keranjang</a>
                </div>
            </aside>
        </form>
    </section>
</x-layouts.app>
