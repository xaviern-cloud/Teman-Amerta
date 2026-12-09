<?php

namespace App\Services\Media;

use App\Models\Pesanan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class BulkDownloadService
{
    public function __construct(private PrivateFileService $files) {}

    /** Bangun ZIP arsip produksi untuk daftar pesanan tertentu atau filter batch/produk. */
    public function buildAndDownload(Collection $orders, string $archivePrefix = 'produksi', ?int $adminId = null): BinaryFileResponse
    {
        $tempDisk = $this->files->tempDisk();
        $tempDisk->makeDirectory('exports');

        $filename = $this->files->sanitizeDownloadName($archivePrefix) . '-' . now()->format('Ymd-His') . '-' . Str::lower(Str::random(5)) . '.zip';
        $relativePath = 'exports/' . $filename;
        $fullPath = $tempDisk->path($relativePath);

        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip ZIP sementara.');
        }

        $manifestStream = fopen('php://temp', 'wb+');
        fwrite($manifestStream, "\xEF\xBB\xBF");
        fputcsv($manifestStream, ['Kode Pesanan', 'Status', 'Produk', 'Varian', 'Unit', 'Kolom', 'Nilai / Berkas']);

        $missingFiles = [];
        $fileCount = 0;

        foreach ($orders as $order) {
            /** @var Pesanan $order */
            $order->loadMissing(['itemPesanan.nilaiKustomPesanan', 'itemPesanan.batchProduk.batch']);

            foreach ($order->itemPesanan as $item) {
                $units = $item->nilaiKustomPesanan->groupBy('nomor_unit');
                foreach ($units as $unitNumber => $values) {
                    $unitFolder = sprintf('%s/item-%02d/unit-%02d', $order->kode_pesanan, $item->id_item_pesanan, (int) $unitNumber);
                    $unitText = [
                        'Kode Pesanan: ' . $order->kode_pesanan,
                        'Produk: ' . $item->nama_produk_transaksi . ($item->nama_varian_transaksi ? ' (' . $item->nama_varian_transaksi . ')' : ''),
                        'Batch: ' . ($item->batchProduk?->batch?->nama ?? '-'),
                        'Unit: ' . $unitNumber,
                        str_repeat('-', 40),
                    ];

                    $usedNames = [];
                    foreach ($values as $value) {
                        if ($value->referensi_berkas) {
                            $ext = pathinfo($value->referensi_berkas, PATHINFO_EXTENSION) ?: 'bin';
                            $baseName = $this->files->sanitizeDownloadName($value->nama_kolom_transaksi);
                            $entryName = $baseName . '.' . $ext;
                            if (isset($usedNames[$entryName])) {
                                $entryName = $baseName . '-' . $value->id_nilai_kustom_pesanan . '.' . $ext;
                            }
                            $usedNames[$entryName] = true;

                            if ($this->files->exists($value->referensi_berkas)) {
                                $zip->addFile($this->files->disk()->path($value->referensi_berkas), $unitFolder . '/' . $entryName);
                                $fileCount++;
                                $unitText[] = $value->nama_kolom_transaksi . ': [FILE] ' . $entryName;
                                fputcsv($manifestStream, [$order->kode_pesanan, $order->status, $item->nama_produk_transaksi, $item->nama_varian_transaksi, $unitNumber, $value->nama_kolom_transaksi, $entryName]);
                            } else {
                                $missingFiles[] = "{$order->kode_pesanan} | Item #{$item->id_item_pesanan} | Unit {$unitNumber} | {$value->nama_kolom_transaksi}: {$value->referensi_berkas}";
                                $unitText[] = $value->nama_kolom_transaksi . ': [MISSING]';
                                fputcsv($manifestStream, [$order->kode_pesanan, $order->status, $item->nama_produk_transaksi, $item->nama_varian_transaksi, $unitNumber, $value->nama_kolom_transaksi, 'MISSING_FILE']);
                            }
                        } else {
                            $textVal = (string) ($value->nilai_teks ?? '');
                            $unitText[] = $value->nama_kolom_transaksi . ': ' . ($textVal !== '' ? $textVal : '-');
                            fputcsv($manifestStream, [$order->kode_pesanan, $order->status, $item->nama_produk_transaksi, $item->nama_varian_transaksi, $unitNumber, $value->nama_kolom_transaksi, $textVal]);
                        }
                    }

                    $zip->addFromString($unitFolder . '/data-personalisasi.txt', implode(PHP_EOL, $unitText) . PHP_EOL);
                }
            }
        }

        rewind($manifestStream);
        $zip->addFromString('data-pesanan.csv', stream_get_contents($manifestStream) ?: '');
        fclose($manifestStream);

        if ($missingFiles !== []) {
            $zip->addFromString('missing-files.txt', "File yang tidak ditemukan di storage:\n" . implode("\n", $missingFiles) . "\n");
        }

        $zip->close();

        Log::info('Admin bulk download production ZIP.', [
            'admin_id' => $adminId,
            'orders_count' => $orders->count(),
            'files_count' => $fileCount,
            'missing_count' => count($missingFiles),
        ]);

        return response()->download($fullPath, $filename, [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }
}
