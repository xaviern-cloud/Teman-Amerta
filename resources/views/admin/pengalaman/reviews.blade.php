<x-admin-layout>
    <x-slot name="header">Ulasan produk</x-slot>
    <div class="space-y-5">
        @include('admin.pengalaman.nav')
        <form method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-amerta-border bg-white p-4">
            @include('admin.pengalaman.filters', ['statusLabels' => ['PUBLISHED' => 'Layak publikasi', 'HIDDEN' => 'Disembunyikan']])
        </form>
        <div class="overflow-x-auto rounded-xl border border-amerta-border bg-white">
            <table class="w-full min-w-[46rem] text-left text-sm">
                <thead class="bg-amerta-surface"><tr><th class="p-3">Produk dan pembeli</th><th class="p-3">Rating</th><th class="p-3">Status</th><th class="p-3">Isi dan tindakan</th></tr></thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr class="align-top border-t border-amerta-border">
                            <td class="p-3">
                                <div class="flex gap-3">
                                    @if ($review->produk->imageUrl(160))
                                        <img loading="lazy" class="h-10 w-10 rounded object-contain" alt="" src="{{ $review->produk->imageUrl(160) }}">
                                    @endif
                                    <div><p class="font-bold">{{ $review->produk->nama }}</p><p>{{ $review->pengguna->nama }}</p></div>
                                </div>
                            </td>
                            <td class="p-3">★ {{ $review->rating }}/5</td>
                            <td class="p-3">
                                <span class="rounded-md bg-amerta-soft px-2 py-1 font-semibold">{{ $review->status === 'HIDDEN' ? 'Disembunyikan' : 'Layak publikasi' }}</span>
                                <p class="mt-2 text-xs">{{ $review->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</p>
                                <p class="text-xs">{{ $review->id_item_pesanan && $review->pesanan->status === 'SELESAI' && $review->pesanan->status_refund === null && $review->pesanan->pembayaran_valid ? 'Pembelian terverifikasi' : 'Pembelian belum terverifikasi' }}</p>
                            </td>
                            <td class="max-w-sm p-3">
                                <p class="line-clamp-2 break-words">{{ $review->judul ?: $review->komentar ?: 'Rating tanpa komentar' }}</p>
                                <details class="mt-2 space-y-3">
                                    <summary class="cursor-pointer font-semibold text-amerta-primary">Baca ulasan dan moderasi</summary>
                                    <a href="{{ route('admin.pesanan.show', $review->pesanan) }}" class="text-amerta-primary hover:underline">{{ $review->pesanan->kode_pesanan }}</a>
                                    @if ($review->itemPesanan?->nama_varian_transaksi)<p>Varian {{ $review->itemPesanan->nama_varian_transaksi }}</p>@endif
                                    <p class="whitespace-pre-line break-words">{{ $review->komentar }}</p>
                                    @if ($review->foto)
                                        <a href="{{ route('reviews.photo', $review) }}"><img loading="lazy" class="h-24 w-24 rounded object-contain" alt="Foto ulasan" src="{{ route('reviews.photo', $review) }}"></a>
                                    @endif
                                    @if ($review->alasan_moderasi)
                                        <p class="break-words text-xs">Moderasi terakhir · {{ $review->alasan_moderasi }} · {{ $review->dimoderasi_pada }}</p>
                                    @endif
                                    <form method="POST" action="{{ route('admin.pengalaman.moderate', $review) }}" class="grid gap-2"
                                          x-data x-on:submit="if (!window.confirm('Simpan perubahan moderasi?')) $event.preventDefault()">
                                        @csrf
                                        @method('PATCH')
                                        @if ($review->status === 'HIDDEN')
                                            <input type="hidden" name="status" value="PUBLISHED">
                                            <input type="hidden" name="kategori" value="pemulihan">
                                        @else
                                            <input type="hidden" name="status" value="HIDDEN">
                                            <label class="grid gap-1">Kategori pelanggaran
                                                <select name="kategori" required class="account-input">
                                                    <option value="">Pilih alasan</option>
                                                    @foreach (['spam' => 'Spam', 'privasi' => 'Pelanggaran privasi', 'pelecehan' => 'Pelecehan', 'tidak-relevan' => 'Tidak relevan', 'pelanggaran' => 'Pelanggaran ketentuan'] as $value => $label)
                                                        <option value="{{ $value }}">{{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                        @endif
                                        <label class="grid gap-1">Alasan moderasi
                                            <textarea name="alasan" class="account-input" required minlength="10" maxlength="470" rows="2"></textarea>
                                        </label>
                                        <x-button type="submit">{{ $review->status === 'HIDDEN' ? 'Pulihkan ulasan' : 'Sembunyikan ulasan' }}</x-button>
                                    </form>
                                </details>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-5">Tidak ada ulasan yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $reviews->links() }}
    </div>
</x-admin-layout>
