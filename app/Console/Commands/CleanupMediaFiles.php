<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class CleanupMediaFiles extends Command
{
    protected $signature = 'media:cleanup
        {--dry-run : Laporkan file sementara kedaluwarsa tanpa menghapus}
        {--hours= : Override masa retensi file sementara dalam jam}';

    protected $description = 'Bersihkan file sementara (temp) yang melewati masa retensi tanpa menyentuh snapshot pesanan';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $hours = $this->option('hours') !== null
            ? max(1, (int) $this->option('hours'))
            : (int) config('catalog-images.temp_retention_hours', 24);

        $cutoff = now()->subHours($hours)->getTimestamp();
        $tempDisk = Storage::disk('temp');

        $scanned = 0;
        $deleted = 0;
        $kept = 0;

        foreach ($tempDisk->allFiles() as $file) {
            $scanned++;
            $lastModified = $tempDisk->lastModified($file);

            if ($lastModified <= $cutoff) {
                if ($dryRun) {
                    $this->line("[DRY-RUN] Akan dihapus: {$file}");
                } else {
                    $tempDisk->delete($file);
                }
                $deleted++;
            } else {
                $kept++;
            }
        }

        $mode = $dryRun ? 'DRY-RUN' : 'EXECUTED';
        $this->info("[{$mode}] Temp dipindai: {$scanned} · Kedaluwarsa: {$deleted} · Dipertahankan: {$kept} (retensi {$hours} jam)");

        return self::SUCCESS;
    }
}
