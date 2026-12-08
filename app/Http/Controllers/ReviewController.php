<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use App\Models\UlasanProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReviewController extends Controller
{
    public function store(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $this->authorizeCustomer($request, $pesanan);
        $data = $request->validate([
            'id_item_pesanan' => ['required_without:id_produk', 'integer'],
            'id_produk' => ['required_without:id_item_pesanan', 'integer'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'judul' => ['nullable', 'string', 'max:100'],
            'komentar' => ['nullable', 'string', 'max:1000'],
            'anonim' => ['sometimes', 'boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=4000,max_height=4000'],
            'hapus_foto' => ['sometimes', 'boolean'],
        ], ['rating.required' => 'Pilih rating 1 sampai 5 bintang.']);

        $photo = $request->hasFile('foto') ? $this->storePhoto($request->file('foto')) : null;

        try {
            $oldPhoto = DB::transaction(function () use ($request, $pesanan, $data, $photo) {
                $order = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
                if (! Pesanan::query()->whereKey($order->getKey())->eligibleForFeedback()->exists()) {
                    throw ValidationException::withMessages(['ulasan' => 'Ulasan hanya dapat dikirim untuk pesanan selesai yang pembayarannya terverifikasi dan tanpa refund.']);
                }

                $items = $order->itemPesanan()->with('batchProduk')
                    ->when(isset($data['id_item_pesanan']), fn ($query) => $query->whereKey($data['id_item_pesanan']),
                        fn ($query) => $query->whereHas('batchProduk', fn ($link) => $link->where('id_produk', $data['id_produk'])))
                    ->limit(2)->get();
                abort_unless($items->count() === 1, 422, 'Pilih satu item dari pesanan ini.');
                $item = $items->first();
                $review = UlasanProduk::withTrashed()->firstOrNew(['id_item_pesanan' => $item->getKey()], [
                    'id_pesanan' => $order->getKey(),
                    'id_pengguna' => $request->user()->getKey(),
                    'id_produk' => $item->batchProduk->id_produk,
                ]);
                $previous = $review->foto;
                $review->fill([
                    'rating' => $data['rating'],
                    'judul' => $data['judul'] ?? null,
                    'komentar' => $data['komentar'] ?? null,
                    'anonim' => $request->boolean('anonim'),
                    'foto' => $photo ?: ($request->boolean('hapus_foto') ? null : $previous),
                ]);
                $review->deleted_at = null;
                $review->save();

                return $previous !== $review->foto ? $previous : null;
            });
        } catch (Throwable $exception) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            throw $exception;
        }

        if ($oldPhoto) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return redirect()->route('orders.mine.show', $pesanan)->with('success', 'Ulasan produk disimpan.');
    }

    public function destroy(Request $request, Pesanan $pesanan, UlasanProduk $ulasan): RedirectResponse
    {
        $this->authorizeCustomer($request, $pesanan);
        $path = DB::transaction(function () use ($pesanan, $ulasan, $request) {
            Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
            $review = UlasanProduk::query()->lockForUpdate()->findOrFail($ulasan->getKey());
            abort_unless((int) $review->id_pesanan === (int) $pesanan->getKey()
                && (int) $review->id_pengguna === (int) $request->user()->getKey(), 404);
            $path = $review->foto;
            $review->update(['foto' => null]);
            $review->delete();

            return $path;
        });

        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return back()->with('success', 'Ulasan telah dihapus.');
    }

    public function photo(Request $request, UlasanProduk $ulasan): StreamedResponse
    {
        $user = $request->user();
        $privateAccess = $user && ($user->isAdmin() || (int) $user->getKey() === (int) $ulasan->id_pengguna);
        abort_unless($privateAccess || UlasanProduk::published()->whereKey($ulasan->getKey())->exists(), 404);
        $disk = Storage::disk('local');
        abort_unless($ulasan->foto && $disk->exists($ulasan->foto), 404);

        return $disk->response($ulasan->foto, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function authorizeCustomer(Request $request, Pesanan $order): void
    {
        abort_unless($request->user()->isCustomer(), 403);
        abort_unless((int) $order->id_pengguna === (int) $request->user()->getKey(), 404);
    }

    private function storePhoto(UploadedFile $file): string
    {
        // Re-encode pixels to remove embedded metadata and store a controlled file type.
        $image = @imagecreatefromstring($file->getContent());
        if ($image === false) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat dibaca.']);
        }

        if (max(imagesx($image), imagesy($image)) > 1600) {
            $width = (int) round(imagesx($image) * 1600 / max(imagesx($image), imagesy($image)));
            $image = imagescale($image, max(1, $width));
        }
        if ($image === false || ! imagepalettetotruecolor($image)) {
            throw ValidationException::withMessages(['foto' => 'Foto tidak dapat diproses.']);
        }
        imagesavealpha($image, true);
        ob_start();
        try {
            $encoded = imagewebp($image, null, 82);
            $contents = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $path = 'foto-ulasan/'.Str::uuid().'.webp';
        if (! $encoded || ! $contents || ! Storage::disk('local')->put($path, $contents)) {
            throw ValidationException::withMessages(['foto' => 'Foto gagal disimpan.']);
        }

        return $path;
    }
}
