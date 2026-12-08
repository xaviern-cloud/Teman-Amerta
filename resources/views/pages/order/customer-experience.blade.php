<section id="ulasan" class="space-y-4 rounded-xl border border-amerta-border bg-white p-5">
    <h2 class="font-display text-xl font-bold">Ulasan produk</h2>
    @foreach ($pesanan->itemPesanan as $item)
        @php
            $review = $userReviews->get($item->getKey());
            $submitted = (int) old('id_item_pesanan') === $item->getKey();
        @endphp
        <article class="space-y-3 rounded-xl border border-amerta-border bg-amerta-surface p-4">
            <h3 class="font-semibold">{{ $item->nama_produk_transaksi }}{{ $item->nama_varian_transaksi ? ' · '.$item->nama_varian_transaksi : '' }}</h3>
            @if ($review?->status === 'HIDDEN')
                <p class="text-sm text-amerta-secondary-text">Disembunyikan oleh moderator. {{ $review->alasan_moderasi }}</p>
            @endif
            <form method="POST" action="{{ route('orders.reviews.store', $pesanan) }}" enctype="multipart/form-data" class="grid gap-3" x-data="{ comment: @js($submitted ? old('komentar', '') : ($review?->komentar ?? '')), preview: null, sending: false }"
                  x-on:submit="sending = true">
                @csrf
                <input type="hidden" name="id_item_pesanan" value="{{ $item->getKey() }}">
                <x-star-rating :value="$submitted ? old('rating') : $review?->rating" legend="Rating produk" />
                <label class="grid gap-1 text-sm font-semibold">Judul opsional
                    <input class="account-input" name="judul" maxlength="100" value="{{ $submitted ? old('judul') : $review?->judul }}">
                </label>
                <label class="grid gap-1 text-sm font-semibold">Ceritakan pengalamanmu dengan produk
                    <textarea class="account-input" name="komentar" rows="3" maxlength="1000" x-model="comment">{{ $submitted ? old('komentar') : $review?->komentar }}</textarea>
                    <span class="text-xs font-normal text-amerta-secondary-text"><span x-text="comment.length"></span>/1000</span>
                </label>
                <label class="grid gap-1 text-sm font-semibold">Foto opsional · JPEG, PNG, atau WebP · maks. 3 MB
                    <input class="account-input" type="file" name="foto" accept="image/jpeg,image/png,image/webp" x-on:change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                </label>
                <template x-if="preview"><img :src="preview" alt="Pratinjau foto ulasan baru" class="h-24 w-24 rounded-lg object-contain"></template>
                @if ($review?->foto)
                    <img loading="lazy" src="{{ route('reviews.photo', $review) }}" alt="Foto ulasan saat ini" class="h-24 w-24 rounded-lg object-contain">
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini</label>
                @endif
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="anonim" value="1" @checked($submitted ? old('anonim') : $review?->anonim)> Tampilkan nama sebagai Pembeli anonim</label>
                @if ($submitted && $errors->any())
                    <p class="text-sm font-semibold text-red-700" role="alert">{{ $errors->first() }}</p>
                @endif
                <div>
                    <x-button type="submit" x-bind:disabled="sending">
                        <span x-show="!sending">{{ $review ? 'Simpan perubahan' : 'Kirim ulasan' }}</span>
                        <span x-cloak x-show="sending">Menyimpan…</span>
                    </x-button>
                </div>
            </form>
            @if ($review)
                <form method="POST" action="{{ route('orders.reviews.destroy', [$pesanan, $review]) }}" x-data x-on:submit="if (!window.confirm('Hapus ulasan ini?')) $event.preventDefault()">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-sm font-semibold text-red-700 hover:underline">Hapus ulasan</button>
                </form>
            @endif
        </article>
    @endforeach
</section>

<section id="feedback-layanan" class="space-y-4 rounded-xl border border-amerta-border bg-white p-5">
    <h2 class="font-display text-xl font-bold">Feedback layanan</h2>
    <p class="text-sm text-amerta-secondary-text">Feedback ini hanya dapat dilihat olehmu dan admin.</p>
    <form method="POST" action="{{ route('orders.feedback.store', $pesanan) }}" class="space-y-4">
        @csrf
        <input type="hidden" name="form_feedback" value="1">
        <x-star-rating :value="old('form_feedback') ? old('rating') : $serviceFeedback?->rating" legend="Kepuasan keseluruhan" />
        <details class="rounded-lg border border-amerta-border p-3">
            <summary class="cursor-pointer text-sm font-semibold">Nilai aspek layanan (opsional)</summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach (\App\Models\FeedbackLayanan::ASPEK as $key => $label)
                    <label class="grid gap-1 text-sm">{{ $label }}
                        <select class="account-input" name="aspek[{{ $key }}]">
                            <option value="">Lewati</option>
                            @foreach (range(1, 5) as $star)
                                <option value="{{ $star }}" @selected((int) old('aspek.'.$key, $serviceFeedback?->aspek[$key] ?? null) === $star)>{{ $star }} bintang</option>
                            @endforeach
                        </select>
                    </label>
                @endforeach
            </div>
        </details>
        @foreach (['pengalaman' => 'Pengalaman', 'kritik' => 'Kritik', 'saran' => 'Saran'] as $field => $label)
            <label class="grid gap-1 text-sm font-semibold">{{ $label }} (opsional)
                <textarea class="account-input" name="{{ $field }}" rows="2" maxlength="1000">{{ old($field, $serviceFeedback?->{$field}) }}</textarea>
            </label>
        @endforeach
        <x-button type="submit">{{ $serviceFeedback ? 'Perbarui feedback' : 'Kirim feedback' }}</x-button>
        <a class="ml-2 text-sm font-semibold text-amerta-primary hover:underline" href="{{ route('orders.feedback.index') }}">Riwayat feedback</a>
    </form>
</section>
