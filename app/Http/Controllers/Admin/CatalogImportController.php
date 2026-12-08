<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CatalogImport;
use App\Services\CatalogImportFile;
use App\Services\CatalogImportSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CatalogImportController extends Controller
{
    public function __construct(
        private CatalogImportSchema $schema,
        private CatalogImportFile $files,
        private CatalogImport $imports,
    ) {}

    public function index(Request $request): View
    {
        $module = $this->module($request->query('modul', 'produk'));
        [, , $fields] = $this->schema->definition($module);
        $guidance = $this->schema->guidance($module);
        $history = DB::table('riwayat_import')->leftJoin('pengguna', 'pengguna.id_pengguna', '=', 'riwayat_import.id_pengguna')
            ->select('riwayat_import.*', 'pengguna.nama as admin')->latest('riwayat_import.created_at')->orderBy('riwayat_import.id')->paginate(12)->withQueryString();

        return view('admin.import.index', compact('module', 'fields', 'guidance', 'history') + ['modules' => CatalogImportSchema::MODULES]);
    }

    public function download(string $modul, string $format): StreamedResponse
    {
        $module = $this->module($modul);
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);
        [$model, , $fields] = $this->schema->definition($module);
        $columns = array_keys($fields);

        return response()->streamDownload(function () use ($module, $format, $model, $columns, $fields) {
            if ($format === 'csv') {
                $stream = fopen('php://output', 'wb');
                $this->files->csvRow($stream, $columns);
                fclose($stream);

                return;
            }
            $this->files->templateXlsx($columns, $this->guide($module, $fields), $this->referenceRows($module, $model));
        }, "template-$module.$format", [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function upload(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'modul' => ['required', 'in:'.implode(',', array_keys(CatalogImportSchema::MODULES))],
            'berkas' => ['required', 'file', 'extensions:csv,xlsx', 'max:2048'],
        ]);
        [, , $fields] = $this->schema->definition($data['modul']);
        $rows = $this->files->read($data['berkas'], array_keys($fields));
        $token = (string) Str::uuid();
        $filename = preg_replace('/[^\pL\pN ._-]+/u', '_', $data['berkas']->getClientOriginalName());
        $preview = [
            'name' => mb_substr($filename ?: 'import', 0, 200),
            'module' => $data['modul'],
            'owner' => $request->user()->getKey(),
            'rows' => $rows,
            'plan' => $this->imports->plan($data['modul'], $rows),
        ];
        Cache::put('catalog-import:'.$token, $preview, now()->addMinutes(30));

        return redirect()->route('admin.import.preview', $token);
    }

    public function preview(Request $request, string $token): View|RedirectResponse
    {
        $preview = $this->loadPreview($request, $token);
        if (! $preview) {
            return redirect()->route('admin.import.index')->with('import_error', 'Preview sudah kedaluwarsa atau telah diproses.');
        }
        $counts = array_count_values(array_column($preview['plan'], 'status'));

        return view('admin.import.preview', compact('preview', 'counts', 'token') + ['modules' => CatalogImportSchema::MODULES]);
    }

    public function errors(Request $request, string $token): StreamedResponse
    {
        $preview = $this->loadPreview($request, $token);
        abort_unless($preview, 404);

        return response()->streamDownload(function () use ($preview) {
            $stream = fopen('php://output', 'wb');
            $this->files->csvRow($stream, ['Baris', 'Status', 'Masalah']);
            foreach ($preview['plan'] as $row) {
                if ($row['issues']) {
                    $this->files->csvRow($stream, [$row['line'], $row['status'], implode(' | ', $row['issues'])]);
                }
            }
            fclose($stream);
        }, 'laporan-error-import.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function confirm(Request $request, string $token): RedirectResponse
    {
        $request->validate(['konfirmasi' => ['accepted'], 'strategi' => ['required', 'in:baru,lewati,perbarui']]);
        $strategy = $request->input('strategi');
        $preview = $this->loadPreview($request, $token);
        if (! $preview) {
            return redirect()->route('admin.import.index')->with('import_error', 'Preview sudah kedaluwarsa atau telah diproses.');
        }

        $receipt = [
            'id' => $token,
            'id_pengguna' => $request->user()->getKey(),
            'modul' => $preview['module'],
            'nama_file' => $preview['name'],
            'strategi' => $strategy,
            'created_at' => now(),
        ];

        try {
            $result = DB::transaction(function () use ($preview, $strategy, $receipt, $token) {
                DB::select('SELECT pg_advisory_xact_lock(?)', [481031]);
                if (DB::table('riwayat_import')->where('id', $token)->exists()) {
                    return null;
                }

                $plan = $this->imports->plan($preview['module'], $preview['rows']);
                if ($plan !== $preview['plan']) {
                    return ['stale' => $plan];
                }

                $counts = array_count_values(array_column($plan, 'status'));
                if (($counts['invalid'] ?? 0) > 0
                    || ($strategy === 'baru' && (isset($counts['update']) || isset($counts['duplicate'])))
                    || ($strategy === 'perbarui' && isset($counts['duplicate']))) {
                    throw ValidationException::withMessages(['import' => 'Periksa baris bermasalah atau pilih strategi yang sesuai. Impor dibatalkan secara keseluruhan.']);
                }

                $written = 0;
                foreach ($plan as $row) {
                    if ($row['status'] === 'new' || ($row['status'] === 'update' && $strategy === 'perbarui')) {
                        $this->imports->save($preview['module'], $row);
                        $written++;
                    }
                }
                $skipped = count($plan) - $written;
                DB::table('riwayat_import')->insert($receipt + [
                    'status' => 'SELESAI', 'berhasil' => $written, 'gagal' => 0, 'dilewati' => $skipped,
                ]);

                return [$written, $skipped];
            });
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('Impor katalog gagal dan dibatalkan.', ['modul' => $preview['module'], 'exception_type' => $exception::class]);
            DB::table('riwayat_import')->insertOrIgnore($receipt + [
                'status' => 'GAGAL', 'berhasil' => 0, 'gagal' => count($preview['rows']), 'dilewati' => 0,
                'ringkasan_error' => 'Penyimpanan gagal. Semua perubahan dibatalkan.',
            ]);
            Cache::forget('catalog-import:'.$token);

            return redirect()->route('admin.import.index', ['modul' => $preview['module']])
                ->with('import_error', 'Impor gagal dan semua perubahan dibatalkan. Buat preview baru sebelum mencoba lagi.');
        }

        if (isset($result['stale'])) {
            Cache::put('catalog-import:'.$token, array_replace($preview, ['plan' => $result['stale']]), now()->addMinutes(30));

            return redirect()->route('admin.import.preview', $token)
                ->withErrors(['import' => 'Data telah berubah. Tinjau preview terbaru sebelum melanjutkan.']);
        }
        Cache::forget('catalog-import:'.$token);

        return redirect()->route('admin.import.index', ['modul' => $preview['module']])
            ->with('success', $result ? "Impor selesai. $result[0] disimpan dan $result[1] dilewati." : 'Impor ini sudah diproses.');
    }

    private function module(mixed $value): string
    {
        abort_unless(is_string($value) && isset(CatalogImportSchema::MODULES[$value]), 404);

        return $value;
    }

    private function loadPreview(Request $request, string $token): ?array
    {
        if (! Str::isUuid($token)) {
            return null;
        }
        $preview = Cache::get('catalog-import:'.$token);
        abort_if($preview && $preview['owner'] !== $request->user()->getKey(), 404);

        return $preview;
    }

    private function guide(string $module, array $fields): iterable
    {
        yield ['Kolom', 'Aturan', 'Contoh (salin hanya jika sesuai)'];
        foreach ($fields as $name => [$rules, $sample]) {
            yield [$name, str_replace('|', ' · ', $rules), $sample];
        }
        yield ['Catatan', 'Isi tab Data Import mulai dari baris 2. Gunakan angka desimal dengan titik, tanggal YYYY-MM-DD, boolean 1/0.'];
        foreach ($this->schema->guidance($module) as $line) {
            yield ['Panduan', $line];
        }
    }

    private function referenceRows(string $module, string $model): iterable
    {
        yield ['Jenis referensi', 'Kode atau nilai yang disalin', 'Nama'];
        foreach ($this->schema->references($module) as $column => [$class, $key, $label]) {
            foreach ($class::query()->orderBy($key)->cursor() as $record) {
                yield [$column, $record->{$key}, $record->{$label}];
            }
        }
        [, $identity] = $this->schema->definition($module);
        if ($identity === ['kode']) {
            foreach ($model::query()->orderBy('kode_import')->cursor() as $record) {
                yield ['Kode existing', $record->kode_import, $record->nama ?? $record->nama_template ?? $record->nama_kolom ?? $record->pertanyaan];
            }
        }
    }
}
