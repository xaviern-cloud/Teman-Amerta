<?php

namespace App\Http\Controllers;

use App\Models\BatchProduk;
use App\Models\ItemKeranjang;
use App\Models\ItemPesanan;
use App\Models\Keranjang;
use App\Models\NilaiKustomPesanan;
use App\Services\PaymentReservation;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\VarianProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    /** Tampilkan ringkasan belanja, form data per unit, dan pembayaran. */
    public function show(Request $request): View|RedirectResponse
    {
        $cart = Keranjang::query()
            ->where('id_pengguna', $request->user()->getKey())
            ->with([
                'itemKeranjang.batchProduk.batch',
                'itemKeranjang.batchProduk.produk',
                'itemKeranjang.varian',
                'itemKeranjang.templateKustom.kolomKustom' => fn ($query) => $query->orderBy('urutan_tampil'),
            ])
            ->first();

        if (!$cart || $cart->itemKeranjang->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }

        $total = $cart->itemKeranjang->sum(fn (ItemKeranjang $item) => $this->unitPrice($item) * $item->jumlah);

        $destination = PaymentReservation::destination();

        return view('pages.checkout.index', compact('cart', 'total', 'destination'));
    }

    /** Cadangkan stok dan kuota bersamaan dengan penyimpanan pesanan. */
    public function store(Request $request): RedirectResponse
    {
        $destination = PaymentReservation::destination();
        if (!$destination) {
            throw ValidationException::withMessages(['cart' => 'Tujuan pembayaran belum tersedia. Silakan kembali setelah panitia mengaktifkan pembayaran.']);
        }
        $paths = [];

        try {
            $order = DB::transaction(function () use ($request, $destination, &$paths) {
                $lockedCart = Keranjang::where('id_pengguna', $request->user()->getKey())->lockForUpdate()->first();
                if (!$lockedCart) {
                    throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
                }
                $items = $lockedCart->itemKeranjang()
                    ->with(['batchProduk.batch', 'batchProduk.produk', 'varian', 'templateKustom.kolomKustom'])
                    ->orderBy('id_batch_produk')->orderBy('id_item_keranjang')->lockForUpdate()
                    ->get();
                if ($items->isEmpty()) {
                    throw ValidationException::withMessages(['cart' => 'Keranjang sudah kosong. Muat ulang halaman.']);
                }

                $validated = $this->validateCustomFields($request, $items);
                $quantitiesByBatchProduct = $items->groupBy('id_batch_produk')
                    ->map(fn ($batchItems) => $batchItems->sum('jumlah'));

                $snapshots = [];
                $totalCents = 0;
                foreach ($items as $item) {
                    $batchProduct = BatchProduk::query()->whereKey($item->id_batch_produk)->lockForUpdate()->firstOrFail();
                    $batchProduct->load('batch');
                    $batch = $batchProduct->batch;
                    $today = now()->toDateString();
                    if (!$batchProduct->ketersediaan || $batch->status !== 'ACTIVE'
                        || $batch->tanggal_mulai->toDateString() > $today
                        || $batch->tanggal_selesai->toDateString() < $today) {
                        throw ValidationException::withMessages(['cart' => 'Salah satu batch sudah tutup atau tidak tersedia. Perbarui keranjang.']);
                    }

                    $ordered = $batchProduct->reservedForUpdate();
                    if ($ordered + $quantitiesByBatchProduct->get($item->id_batch_produk, 0) > $batchProduct->kuota) {
                        throw ValidationException::withMessages(['cart' => "Kuota {$batchProduct->produk()->value('nama')} tidak mencukupi untuk jumlah di keranjang."]);
                    }

                    $product = Produk::query()->whereKey($batchProduct->id_produk)->lockForUpdate()->firstOrFail();
                    if ($product->status !== 'AKTIF') {
                        throw ValidationException::withMessages(['cart' => 'Salah satu produk sudah tidak aktif.']);
                    }

                    $variant = null;
                    if ($item->id_varian) {
                        $variant = VarianProduk::query()->whereKey($item->id_varian)->lockForUpdate()->firstOrFail();
                        if ((int) $variant->id_produk !== (int) $product->id_produk || $variant->ketersediaan < $item->jumlah) {
                            throw ValidationException::withMessages(['cart' => "Stok varian {$variant->nama} tidak mencukupi."]);
                        }
                        $variant->decrement('ketersediaan', $item->jumlah);
                        $price = (float) $variant->harga;
                    } else {
                        if ($product->varian()->exists()) {
                            throw ValidationException::withMessages(['cart' => 'Pilih varian produk sebelum checkout.']);
                        }
                        if ($product->ketersediaan_dasar !== null && $product->ketersediaan_dasar < $item->jumlah) {
                            throw ValidationException::withMessages(['cart' => "Stok {$product->nama} tidak mencukupi."]);
                        }
                        if ($product->ketersediaan_dasar !== null) {
                            $product->decrement('ketersediaan_dasar', $item->jumlah);
                        }
                        $price = (float) ($product->harga_dasar ?? 0);
                    }

                    $template = $item->templateKustom;
                    if ($template) {
                        if ((int) $template->id_produk !== (int) $product->id_produk || $template->status !== 'AKTIF') {
                            throw ValidationException::withMessages(['cart' => 'Template data produk tidak lagi tersedia.']);
                        }
                    } elseif ($product->templateKustom()->where('status', 'AKTIF')->exists()) {
                        throw ValidationException::withMessages(['cart' => 'Pilih template data untuk produk ini sebelum checkout.']);
                    }

                    $unitCents = (int) round($price * 100);
                    $totalCents += $unitCents * $item->jumlah;
                    $snapshots[] = compact('item', 'batchProduct', 'product', 'variant', 'template', 'price');
                }

                if ($totalCents < 1) {
                    throw ValidationException::withMessages(['cart' => 'Total pesanan tidak valid. Hubungi admin untuk memeriksa harga produk.']);
                }

                $order = Pesanan::create([
                    'kode_pesanan' => $this->newOrderCode(),
                    'tanggal_pesanan' => now(),
                    'total_pembayaran' => number_format($totalCents / 100, 2, '.', ''),
                    'status' => Pesanan::WAITING,
                    'tujuan_pembayaran' => $destination,
                    'batas_pembayaran' => now()->addMinutes(config('payment.minutes')),
                    'id_pengguna' => $request->user()->getKey(),
                ]);

                foreach ($snapshots as $snapshot) {
                    /** @var ItemKeranjang $cartItem */
                    $cartItem = $snapshot['item'];
                    $template = $snapshot['template'];
                    $orderItem = ItemPesanan::create([
                        'nama_produk_transaksi' => $snapshot['product']->nama,
                        'nama_varian_transaksi' => $snapshot['variant']?->nama,
                        'jumlah' => $cartItem->jumlah,
                        'harga_satuan' => number_format($snapshot['price'], 2, '.', ''),
                        'subtotal' => number_format(($snapshot['price'] * $cartItem->jumlah), 2, '.', ''),
                        'id_varian' => $snapshot['variant']?->id_varian,
                        'id_pesanan' => $order->id_pesanan,
                        'id_batch_produk' => $snapshot['batchProduct']->id_batch_produk,
                        'id_template_kustom' => $template?->id_template_kustom,
                    ]);

                    if ($template) {
                        foreach (range(1, $cartItem->jumlah) as $unit) {
                            foreach ($template->kolomKustom as $field) {
                                $inputKey = "custom.{$cartItem->id_item_keranjang}.{$unit}.{$field->id_kolom_kustom}";
                                $value = data_get($validated, $inputKey);
                                $file = $request->file($inputKey);
                                $filePath = null;
                                if ($field->tipe_masukan === 'file' && $file) {
                                    $filePath = $file->store('custom-order-files', 'local');
                                    if (!$filePath) {
                                        throw ValidationException::withMessages([$inputKey => 'Berkas gagal diunggah. Coba kembali.']);
                                    }
                                    $paths[] = $filePath;
                                }

                                if (($value === null || $value === '') && !$filePath) {
                                    continue;
                                }

                                NilaiKustomPesanan::create([
                                    'nomor_unit' => $unit,
                                    'nama_kolom_transaksi' => $field->nama_kolom,
                                    'nilai_teks' => $field->tipe_masukan === 'file' ? null : (string) $value,
                                    'referensi_berkas' => $filePath,
                                    'id_kolom_kustom' => $field->id_kolom_kustom,
                                    'id_item_pesanan' => $orderItem->id_item_pesanan,
                                    'tipe_masukan_transaksi' => $field->tipe_masukan,
                                ]);
                            }
                        }
                    }

                    $cartItem->delete();
                }

                return $order;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($paths);
            throw $exception;
        }

        return redirect()->route('orders.mine.show', $order)->with('success', 'Pesanan dibuat. Stok sudah dicadangkan untukmu.');
    }

    /** Tampilkan konfirmasi sukses hanya kepada pemilik pesanan. */
    public function success(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);
        return redirect()->route('orders.mine.show', $pesanan);
    }

    private function validateCustomFields(Request $request, $items): array
    {
        $rules = [];
        $labels = [];
        foreach ($items as $item) {
            $template = $item->templateKustom;
            if (!$template) {
                continue;
            }
            foreach (range(1, $item->jumlah) as $unit) {
                foreach ($template->kolomKustom as $field) {
                    $key = "custom.{$item->id_item_keranjang}.{$unit}.{$field->id_kolom_kustom}";
                    $labels[$key] = "{$item->batchProduk->produk->nama}, unit {$unit}, {$field->nama_kolom}";
                    $required = $field->wajib ? 'required' : 'nullable';
                    $rules[$key] = match ($field->tipe_masukan) {
                        'number' => [$required, 'numeric'],
                        'email' => [$required, 'string', 'email', 'max:255'],
                        'date' => [$required, 'date'],
                        'select' => [$required, Rule::in($field->opsi_pilihan ?? [])],
                        'file' => [$required, 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                        'textarea' => [$required, 'string', 'max:5000'],
                        default => [$required, 'string', 'max:1000'],
                    };
                }
            }
        }
        return Validator::make($request->all(), $rules, [], $labels)->validate();
    }

    private function unitPrice(ItemKeranjang $item): float
    {
        return (float) ($item->varian?->harga ?? $item->batchProduk?->produk?->harga_dasar ?? 0);
    }

    private function newOrderCode(): string
    {
        do {
            $code = 'TA-' . strtoupper(Str::random(10));
        } while (Pesanan::query()->where('kode_pesanan', $code)->exists());

        return $code;
    }
}
