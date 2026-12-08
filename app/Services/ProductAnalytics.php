<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\Produk;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductAnalytics
{
    private function completedLines(): Query
    {
        return DB::table('item_pesanan as item')
            ->join('pesanan as order_data', 'order_data.id_pesanan', '=', 'item.id_pesanan')
            ->join('batch_produk as link', 'link.id_batch_produk', '=', 'item.id_batch_produk')
            ->where('order_data.status', 'SELESAI')
            ->whereNull('order_data.status_refund')
            ->whereExists(fn (Query $payment) => $payment->selectRaw('1')->from('pembayaran')
                ->whereColumn('pembayaran.id_pesanan', 'order_data.id_pesanan')
                ->where('pembayaran.status', 'TERVERIFIKASI'));
    }

    public function sales(?CarbonInterface $since = null): Query
    {
        return $this->completedLines()
            ->when($since, fn (Query $query) => $query->whereRaw(
                'COALESCE(order_data.diserahkan_pada, order_data.tanggal_pesanan) >= ?', [$since]
            ))
            ->groupBy('link.id_produk')
            ->selectRaw('link.id_produk, SUM(item.jumlah) AS unit_terjual');
    }

    public function summary(?CarbonInterface $since): array
    {
        $events = DB::table('aktivitas_produk')
            ->when($since, fn (Query $query) => $query->where('terjadi_pada', '>=', $since));
        $counts = (clone $events)->whereIn('jenis', ['PRODUCT_VIEW', 'ADD_TO_CART'])
            ->groupBy('jenis')->selectRaw('jenis, COUNT(*) AS total')->pluck('total', 'jenis');
        $views = $events->where('jenis', 'PRODUCT_VIEW')
            ->join('produk', 'produk.id_produk', '=', 'aktivitas_produk.id_produk')
            ->groupBy('produk.id_produk', 'produk.nama')
            ->selectRaw('produk.nama, COUNT(*) AS total')
            ->orderByDesc('total')->orderBy('produk.id_produk')->limit(5)->get();
        $sales = $this->sales($since);
        $totalSold = DB::query()->fromSub(clone $sales, 'penjualan')->sum('unit_terjual');
        $topSold = DB::query()->fromSub($sales, 'penjualan')
            ->join('produk', 'produk.id_produk', '=', 'penjualan.id_produk')
            ->select('produk.nama', 'penjualan.unit_terjual as total')
            ->orderByDesc('total')->orderBy('produk.id_produk')->limit(5)->get();

        return [
            'metrics' => ['Tampilan produk' => $counts['PRODUCT_VIEW'] ?? 0, 'Penambahan ke keranjang' => $counts['ADD_TO_CART'] ?? 0, 'Unit terjual' => $totalSold],
            'rankings' => ['Produk terlaris' => $topSold, 'Produk paling banyak dilihat' => $views],
        ];
    }

    public function bestSellers(): Builder
    {
        return Produk::query()->joinSub($this->sales(), 'penjualan', 'penjualan.id_produk', '=', 'produk.id_produk')
            ->where('produk.status', 'AKTIF')
            ->whereHas('batchProduk', fn ($batch) => $batch->denganSisaKuota())
            ->where(fn ($stock) => $stock->whereHas('varian', fn ($variant) => $variant->where('ketersediaan', '>', 0))
                ->orWhere(fn ($base) => $base->doesntHave('varian')
                    ->where(fn ($quantity) => $quantity->whereNull('ketersediaan_dasar')->orWhere('ketersediaan_dasar', '>', 0))))
            ->select('produk.*', 'penjualan.unit_terjual')
            ->orderByDesc('penjualan.unit_terjual')->orderBy('produk.id_produk')->limit(4);
    }

    public function recordView(Request $request, Produk $product): bool
    {
        if ($request->user()?->isAdmin() || ! $request->isMethod('GET')) {
            return false;
        }

        $now = now();
        $key = hash_hmac('sha256', implode(':', [$request->session()->getId(), $product->getKey(), intdiv($now->timestamp, 1800)]), config('app.key'));

        return DB::table('aktivitas_produk')->insertOrIgnore([
            'id_produk' => $product->getKey(),
            'id_pengguna' => $request->user()?->getKey(),
            'jenis' => 'PRODUCT_VIEW',
            'kunci_view' => $key,
            'terjadi_pada' => $now,
        ]) === 1;
    }

    public function recordCart(Request $request, int $productId, int $quantity): void
    {
        if ($request->user()->isAdmin()) {
            return;
        }

        DB::table('aktivitas_produk')->insert([
            'id_produk' => $productId,
            'id_pengguna' => $request->user()->getKey(),
            'jenis' => 'ADD_TO_CART',
            'jumlah' => $quantity,
            'terjadi_pada' => now(),
        ]);
    }

    public function recordPurchase(Pesanan $order): void
    {
        if ($order->pengguna?->isAdmin()) {
            return;
        }

        $rows = $this->completedLines()->where('order_data.id_pesanan', $order->getKey())
            ->get(['link.id_produk', 'item.id_item_pesanan', 'item.jumlah'])
            ->map(fn ($item) => [
                'id_produk' => $item->id_produk,
                'id_pengguna' => $order->id_pengguna,
                'id_item_pesanan' => $item->id_item_pesanan,
                'jenis' => 'PURCHASE',
                'jumlah' => $item->jumlah,
                'terjadi_pada' => $order->diserahkan_pada ?? now(),
            ])->all();

        if ($rows !== []) {
            DB::table('aktivitas_produk')->insertOrIgnore($rows);
        }
    }
}
