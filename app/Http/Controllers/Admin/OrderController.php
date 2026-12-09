<?php

namespace App\Http\Controllers\Admin;

use App\Services\ProductAnalytics;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Services\PaymentReservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    private const STATUSES = [
        Pesanan::WAITING,
        Pesanan::EXPIRED,
        'MENUNGGU VERIFIKASI',
        'PEMBAYARAN DITOLAK',
        'DIPROSES',
        'SIAP DIAMBIL',
        'SELESAI',
        'DIBATALKAN',
    ];

    /** Tampilkan daftar pesanan beserta pencarian dan filter status. */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $orders = Pesanan::query()
            ->with(['pengguna', 'pembayaran' => fn ($query) => $query->orderByDesc('id_pembayaran')])
            ->withCount('itemPesanan')
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('kode_pesanan', 'like', "%{$search}%")
                        ->orWhereHas('pengguna', fn ($user) => $user
                            ->where('nama', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tanggal_pesanan')
            ->paginate(20)
            ->withQueryString();

        $statusOptions = self::STATUSES;
        $batches = \App\Models\Batch::query()->orderByDesc('id_batch')->get(['id_batch', 'nama']);
        $products = \App\Models\Produk::query()->orderBy('nama')->get(['id_produk', 'nama']);

        return view('admin.pesanan.index', compact('orders', 'status', 'search', 'statusOptions', 'batches', 'products'));
    }

    /** Tampilkan rekap unit dan omzet pesanan berbayar aktif per batch menggunakan Query Builder. */
    public function recap(): View
    {
        $includedStatuses = ['DIPROSES', 'SIAP DIAMBIL', 'SELESAI'];

        $batchRecap = DB::table('item_pesanan')
            ->join('pesanan', 'pesanan.id_pesanan', '=', 'item_pesanan.id_pesanan')
            ->join('batch_produk', 'batch_produk.id_batch_produk', '=', 'item_pesanan.id_batch_produk')
            ->join('batch', 'batch.id_batch', '=', 'batch_produk.id_batch')
            ->whereIn('pesanan.status', $includedStatuses)
            ->groupBy('batch.id_batch', 'batch.nama', 'batch.status', 'batch.tanggal_mulai', 'batch.tanggal_selesai')
            ->orderByDesc('batch.tanggal_mulai')
            ->orderByDesc('batch.id_batch')
            ->select([
                'batch.id_batch',
                'batch.nama',
                'batch.status',
                'batch.tanggal_mulai',
                'batch.tanggal_selesai',
            ])
            ->selectRaw('coalesce(sum(item_pesanan.jumlah), 0) as total_unit')
            ->selectRaw('coalesce(sum(item_pesanan.subtotal), 0) as total_subtotal')
            ->selectRaw('count(distinct pesanan.id_pesanan) as total_pesanan')
            ->get();

        $summary = [
            'total_batch' => $batchRecap->count(),
            'total_unit' => (int) $batchRecap->sum('total_unit'),
            'total_subtotal' => (float) $batchRecap->sum('total_subtotal'),
        ];

        return view('admin.pesanan.rekap', compact('batchRecap', 'summary', 'includedStatuses'));
    }

    /** Tampilkan rincian, pembayaran, dan data kustom pesanan. */
    public function show(Pesanan $pesanan): View
    {
        $pesanan->load([
            'pengguna',
            'refundDicatatOleh',
            'petugasSerahTerima',
            'petugasPembatalan',
            'pembayaran' => fn ($query) => $query->with(['pengunggah', 'pemeriksa'])->orderByDesc('id_pembayaran'),
            'itemPesanan.batchProduk.batch',
            'itemPesanan.nilaiKustomPesanan',
        ]);

        $nextStatuses = $this->nextStatuses($pesanan->status);

        return view('admin.pesanan.show', compact('pesanan', 'nextStatuses'));
    }

    private function nextStatuses(string $status): array
    {
        return match ($status) {
            'DIPROSES' => ['SIAP DIAMBIL', 'DIBATALKAN'],
            'SIAP DIAMBIL' => ['SIAP DIAMBIL', 'SELESAI', 'DIBATALKAN'],
            Pesanan::WAITING, 'PEMBAYARAN DITOLAK', 'MENUNGGU VERIFIKASI' => ['DIBATALKAN'],
            default => [],
        };
    }

    public function updateStatus(Request $request, Pesanan $pesanan, ProductAnalytics $analytics): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:SIAP DIAMBIL,SELESAI,DIBATALKAN'],
            'lokasi_ambil' => ['exclude_unless:status,SIAP DIAMBIL', 'required', 'string', 'max:255'],
            'mulai_ambil' => ['exclude_unless:status,SIAP DIAMBIL', 'required', 'date_format:Y-m-d\TH:i'],
            'akhir_ambil' => ['exclude_unless:status,SIAP DIAMBIL', 'required', 'date_format:Y-m-d\TH:i', 'after:mulai_ambil'],
            'kontak_ambil' => ['exclude_unless:status,SIAP DIAMBIL', 'required', 'string', 'max:255'],
            'alasan_batal' => ['exclude_unless:status,DIBATALKAN', 'required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $pesanan, $data, $analytics) {
            $order = Pesanan::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();
            if (! in_array($data['status'], $this->nextStatuses($order->status), true)) {
                throw ValidationException::withMessages(['status' => 'Status pesanan sudah berubah. Periksa kembali rinciannya.']);
            }

            if ($data['status'] === 'SIAP DIAMBIL') {
                foreach (['mulai_ambil', 'akhir_ambil'] as $key) {
                    $data[$key] = Carbon::parse($data[$key], 'Asia/Jakarta')->timezone(config('app.timezone'));
                }
                if ($data['akhir_ambil']->isPast()) {
                    throw ValidationException::withMessages(['akhir_ambil' => 'Waktu akhir pengambilan sudah lewat.']);
                }
            }

            if ($data['status'] === 'SELESAI') {
                $data['diserahkan_pada'] = now();
                $data['diserahkan_oleh'] = $request->user()->getKey();
            }

            if ($data['status'] === 'DIBATALKAN') {
                PaymentReservation::releaseStock($order);
                $data['dibatalkan_pada'] = now();
                $data['dibatalkan_oleh'] = $request->user()->getKey();
                $paid = $order->pembayaran()->where('status', 'TERVERIFIKASI')->sum('nominal_pembayaran');
                if ($paid > 0) {
                    $data['nominal_refund'] = $paid;
                    $data['status_refund'] = 'MENUNGGU PENGEMBALIAN';
                } elseif ($order->pembayaran()->exists()) {
                    $data['status_refund'] = 'PERLU DITINJAU';
                }
                $order->pembayaran()->where('status', 'MENUNGGU VERIFIKASI')->update([
                    'status' => 'DIBATALKAN', 'diverifikasi_pada' => now(),
                    'catatan_verifikasi' => 'Pesanan dibatalkan sebelum verifikasi selesai.',
                ]);
            }
            $order->update($data);
            if ($order->status === 'SELESAI') {
                $analytics->recordPurchase($order);
            }
        });

        return redirect()->route('admin.pesanan.show', $pesanan)->with('success', 'Informasi pesanan telah diperbarui.');
    }

    public function recordRefund(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $data = $request->validate([
            'tindakan' => ['required', 'in:konfirmasi_dana,dana_tidak_masuk,sudah_dikembalikan'],
            'nominal_refund' => ['exclude_unless:tindakan,konfirmasi_dana', 'required', 'decimal:0,2', 'gt:0', 'max:9999999999.99', 'numeric'],
            'referensi_refund' => ['exclude_if:tindakan,konfirmasi_dana', 'required', 'string', 'min:3', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $pesanan, $data) {
            $actorId = $request->user()?->getKey();
            abort_unless($actorId !== null, 403);

            $order = Pesanan::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();
            $action = $data['tindakan'];
            $allowedActions = match ($order->status_refund) {
                'PERLU DITINJAU' => ['konfirmasi_dana', 'dana_tidak_masuk'],
                'MENUNGGU PENGEMBALIAN' => ['sudah_dikembalikan'],
                default => [],
            };
            if ($order->status !== 'DIBATALKAN' || ! in_array($action, $allowedActions, true)) {
                throw ValidationException::withMessages(['tindakan' => 'Status pengembalian sudah berubah. Periksa kembali catatan pesanan.']);
            }

            $paidCents = (int) round((float) $order->pembayaran()->where('status', 'TERVERIFIKASI')->sum('nominal_pembayaran') * 100);
            $orderTotalCents = (int) round((float) $order->total_pembayaran * 100);
            if ($paidCents > 0 && ($action === 'dana_tidak_masuk'
                || ($action === 'konfirmasi_dana' && (int) round((float) $data['nominal_refund'] * 100) !== $paidCents))) {
                throw ValidationException::withMessages(['nominal_refund' => 'Nominal harus sesuai pembayaran terverifikasi.']);
            }
            if ($paidCents === 0 && $action === 'konfirmasi_dana'
                && (int) round((float) $data['nominal_refund'] * 100) > $orderTotalCents) {
                throw ValidationException::withMessages(['nominal_refund' => 'Nominal pengembalian tidak boleh melebihi total pesanan.']);
            }
            if ($action === 'sudah_dikembalikan' && ($order->nominal_refund === null || (float) $order->nominal_refund <= 0)) {
                throw ValidationException::withMessages(['tindakan' => 'Nominal pengembalian belum tercatat untuk pesanan ini.']);
            }

            $order->update([
                'status_refund' => match ($action) {
                    'konfirmasi_dana' => 'MENUNGGU PENGEMBALIAN',
                    'dana_tidak_masuk' => 'DANA TIDAK MASUK',
                    'sudah_dikembalikan' => 'SUDAH DIKEMBALIKAN',
                },
                'nominal_refund' => match ($action) {
                    'konfirmasi_dana' => number_format((float) $data['nominal_refund'], 2, '.', ''),
                    'dana_tidak_masuk' => null,
                    'sudah_dikembalikan' => $order->nominal_refund,
                },
                'referensi_refund' => $action === 'konfirmasi_dana' ? null : trim((string) $data['referensi_refund']),
                'refund_dicatat_pada' => now(),
                'refund_dicatat_oleh' => $actorId,
            ]);
        });

        return redirect()->route('admin.pesanan.show', $pesanan)->with('success', 'Catatan pengembalian dana telah disimpan.');
    }

    /** Ekspor ringkasan pesanan hasil filter ke berkas CSV. */
    public function export(Request $request): StreamedResponse
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $orders = Pesanan::query()
            ->with('pengguna')
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('kode_pesanan', 'like', "%{$search}%")
                    ->orWhereHas('pengguna', fn ($user) => $user
                        ->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            }))
            ->orderByDesc('tanggal_pesanan')
            ->get();

        return response()->streamDownload(function () use ($orders) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Kode Pesanan', 'Tanggal', 'Nama Pemesan', 'Email', 'Total', 'Status']);
            foreach ($orders as $order) {
                fputcsv($stream, [
                    $order->kode_pesanan,
                    $order->tanggal_pesanan,
                    $order->pengguna?->nama,
                    $order->pengguna?->email,
                    $order->total_pembayaran,
                    $order->status,
                ]);
            }
            fclose($stream);
        }, 'rekap-pesanan-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Unduh arsip ZIP file personalisasi untuk satu pesanan. */
    public function downloadOrderZip(Request $request, Pesanan $pesanan, \App\Services\Media\BulkDownloadService $bulk): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        return $bulk->buildAndDownload(collect([$pesanan]), $pesanan->kode_pesanan, $request->user()?->getKey());
    }

    /** Unduh arsip ZIP file personalisasi massal berdasarkan batch, produk, dan status pesanan. */
    public function bulkDownload(Request $request, \App\Services\Media\BulkDownloadService $bulk): \Symfony\Component\HttpFoundation\BinaryFileResponse|RedirectResponse
    {
        $data = $request->validate([
            'id_batch' => ['nullable', 'integer'],
            'id_produk' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:' . implode(',', self::STATUSES)],
        ]);

        $statuses = ! empty($data['status'])
            ? [$data['status']]
            : ['DIPROSES', 'SIAP DIAMBIL', 'SELESAI'];

        $orders = Pesanan::query()
            ->whereIn('status', $statuses)
            ->when(! empty($data['id_batch']), fn ($q) => $q->whereHas('itemPesanan.batchProduk', fn ($bp) => $bp->where('id_batch', $data['id_batch'])))
            ->when(! empty($data['id_produk']), fn ($q) => $q->whereHas('itemPesanan.batchProduk', fn ($bp) => $bp->where('id_produk', $data['id_produk'])))
            ->orderBy('id_pesanan')
            ->limit(250)
            ->get();

        if ($orders->isEmpty()) {
            return redirect()->route('admin.pesanan.index')
                ->with('error', 'Tidak ada pesanan yang cocok dengan filter bulk download.');
        }

        $prefix = ! empty($data['id_batch']) ? 'batch-' . $data['id_batch'] : 'produksi-terpilih';

        return $bulk->buildAndDownload($orders, $prefix, $request->user()?->getKey());
    }
}
