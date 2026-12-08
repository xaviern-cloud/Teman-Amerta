<?php

namespace App\Services;

use App\Models\KolomKustom;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CatalogImport
{
    public function __construct(private CatalogImportSchema $schema) {}

    public function plan(string $module, array $rows): array
    {
        [$model, $identity, $fields] = $this->schema->definition($module);
        $rules = array_map(fn ($field) => $field[0], $fields);
        $inputs = array_column($rows, 'values');
        $references = [];
        foreach ($this->schema->references($module) as $column => [$class, $key]) {
            $query = $class::query()->whereIn($key, array_unique(array_filter(array_column($inputs, $column), fn ($value) => $value !== null && $value !== '')));
            if ($column === 'kode_template') {
                $query->withCount('kolomKustom');
            }
            $references[$column] = $query->get()->keyBy($key);
        }

        $foreignColumns = ['kategori' => 'id_kategori', 'kode_produk' => 'id_produk', 'kode_batch' => 'id_batch', 'kode_template' => 'id_template_kustom'];
        $identityColumns = array_map(fn ($column) => $foreignColumns[$column] ?? ($column === 'kode' ? 'kode_import' : $column), $identity);
        $existingQuery = $model::query();
        foreach ($identity as $index => $column) {
            $values = array_unique(array_filter(array_column($inputs, $column), fn ($value) => $value !== null && $value !== ''));
            if (isset($references[$column])) {
                $values = $references[$column]->modelKeys();
            }
            $existingQuery->whereIn($identityColumns[$index], $values);
        }
        if ($module === 'batch-produk') {
            $existingQuery->withExists(['itemKeranjang', 'itemPesanan']);
        } elseif ($module === 'template') {
            $existingQuery->withExists(['itemKeranjang', 'itemPesanan']);
        } elseif ($module === 'kolom') {
            $existingQuery->withExists(['nilaiKustomItemKeranjang', 'nilaiKustomPesanan']);
        }
        $existing = $existingQuery->get()->keyBy(fn (Model $record) => $this->key($record->only($identityColumns), $identityColumns));
        $templateFields = $module === 'kolom'
            ? KolomKustom::query()->whereIn('id_template_kustom', $references['kode_template']->modelKeys())
                ->get(['id_kolom_kustom', 'id_template_kustom', 'nama_kolom'])->groupBy('id_template_kustom')
            : collect();
        $seen = [];
        $fieldNames = [];
        $newFieldCount = [];
        $plan = [];

        foreach ($rows as $row) {
            $input = $row['values'];
            foreach ($rules as $column => $rule) {
                if (str_contains($rule, '|boolean') && in_array(strtolower($input[$column] ?? ''), ['true', 'false'], true)) {
                    $input[$column] = strtolower($input[$column]) === 'true' ? '1' : '0';
                }
            }
            $data = Arr::except($input, ['kode', ...array_keys($references)]);
            if (isset($input['kode'])) {
                $data['kode_import'] = $input['kode'];
            }
            $validator = Validator::make($input, $rules);
            $issues = [];
            foreach ($validator->errors()->getMessages() as $column => $messages) {
                $issues[] = "$column · ".implode(' ', $messages);
            }
            if ($row['problem']) {
                $issues[] = $row['problem'];
            }
            $matched = [];
            foreach ($references as $column => $records) {
                if (filled($input[$column] ?? null)) {
                    $matched[$column] = $records->get($input[$column]);
                    if (! $matched[$column]) {
                        $issues[] = "$column · Referensi tidak ditemukan.";
                    } else {
                        $data[$foreignColumns[$column]] = $matched[$column]->getKey();
                    }
                }
            }
            $key = $this->key($data, $identityColumns);
            $previous = $existing->get($key);
            if (! $issues) {
                $issues = $this->businessIssues($module, $input, $matched, $previous);
            }
            if ($module === 'kolom' && ! $issues) {
                $templateId = $data['id_template_kustom'];
                $fieldName = mb_strtolower($data['nama_kolom']);
                $fieldKey = $templateId.':'.$fieldName;
                $siblings = $templateFields->get($templateId, collect());
                $nameOwner = $siblings->first(fn ($field) => mb_strtolower($field->nama_kolom) === $fieldName);
                if (($nameOwner && $nameOwner->getKey() !== $previous?->getKey())
                    || (isset($fieldNames[$fieldKey]) && $fieldNames[$fieldKey] !== $key)) {
                    $issues[] = 'nama_kolom · Nama sudah digunakan dalam template ini.';
                }
                if (! $previous && ! isset($seen[$key]) && ($siblings->count() + ($newFieldCount[$templateId] ?? 0) >= 30)) {
                    $issues[] = 'kode_template · Template dibatasi hingga 30 kolom.';
                }
                if (! $issues && ! isset($seen[$key])) {
                    $fieldNames[$fieldKey] = $key;
                    if (! $previous) {
                        $newFieldCount[$templateId] = ($newFieldCount[$templateId] ?? 0) + 1;
                    }
                }
            }

            $status = $issues ? 'invalid' : (isset($seen[$key]) ? 'duplicate' : ($previous ? 'update' : 'new'));
            if ($status === 'duplicate') {
                $issues[] = 'Identitas yang sama sudah muncul pada baris '.$seen[$key].'.';
            }
            if (! $issues) {
                $seen[$key] = $row['line'];
            }

            $extra = $this->splitChild($module, $data);
            $plan[] = $row + [
                'status' => $status,
                'issues' => $issues,
                'data' => $data,
                'extra' => $extra,
                'target' => $previous?->getKey(),
                'snapshot' => $previous ? hash('sha256', serialize($this->snapshot($previous->getRawOriginal()))) : null,
            ];
        }

        return $plan;
    }

    public function save(string $module, array $row): void
    {
        [$model] = $this->schema->definition($module);
        $record = $row['target'] !== null ? $model::query()->lockForUpdate()->findOrFail($row['target']) : new $model;
        if ($row['snapshot'] !== null) {
            // Existing rows are locked here; relation flags were read during the confirmation preview.
            $fields = $record->getRawOriginal();
            $flags = match ($module) {
                'batch-produk', 'template' => [
                    'item_keranjang_exists' => $record->itemKeranjang()->exists(),
                    'item_pesanan_exists' => $record->itemPesanan()->exists(),
                ],
                'kolom' => [
                    'nilai_kustom_item_keranjang_exists' => $record->nilaiKustomItemKeranjang()->exists(),
                    'nilai_kustom_pesanan_exists' => $record->nilaiKustomPesanan()->exists(),
                ],
                default => [],
            };
            if (! hash_equals($row['snapshot'], hash('sha256', serialize($this->snapshot($fields + $flags))))) {
                throw ValidationException::withMessages(['import' => 'Data berubah saat impor. Periksa kembali menggunakan preview baru.']);
            }
        }
        $record->fill(Arr::except($row['data'], 'kode_import'));
        if (isset($row['data']['kode_import'])) {
            $record->kode_import = $row['data']['kode_import'];
        }
        $record->save();

        if ($module === 'batch' && $row['extra']['id_produk']) {
            $record->batchProduk()->create($row['extra']);
        }
        if ($module === 'template' && $row['extra']['nama_kolom']) {
            $record->kolomKustom()->create($row['extra'] + ['urutan_tampil' => 1]);
        }
    }

    private function key(array $data, array $columns): string
    {
        return json_encode(array_map(fn ($column) => isset($data[$column]) ? (string) $data[$column] : null, $columns), JSON_THROW_ON_ERROR);
    }

    private function snapshot(array $fields): array
    {
        ksort($fields);

        return $fields;
    }

    private function businessIssues(string $module, array $input, array $references, ?Model $record): array
    {
        $issues = [];
        if (in_array($module, ['batch', 'batch-produk', 'template'], true)
            && isset($references['kode_produk']) && $references['kode_produk']->status !== 'AKTIF') {
            $issues[] = 'kode_produk · Produk harus berstatus aktif.';
        }
        if ($module === 'batch' && (($record && ($input['kode_produk'] || $input['kuota'] || $input['ketersediaan'] !== null))
            || (! $record && ! $input['kode_produk']))) {
            $issues[] = 'kode_produk · Isi produk pertama untuk batch baru. Kosongkan data produk ketika memperbarui batch.';
        }
        if ($module === 'batch-produk' && $record && ($record->item_keranjang_exists || $record->item_pesanan_exists)) {
            $issues[] = 'kuota · Produk dalam batch sudah dipakai transaksi. Perbarui melalui form batch.';
        }
        if ($module === 'template') {
            if (($record && ($input['nama_kolom_awal'] || $input['tipe_masukan'] || $input['wajib'] !== null || $input['opsi']))
                || (! $record && ! $input['nama_kolom_awal'])) {
                $issues[] = 'nama_kolom_awal · Isi kolom awal untuk template baru. Kosongkan data kolom ketika memperbarui metadata.';
            }
            if ($record && (int) $record->id_produk !== $references['kode_produk']->getKey()
                && ($record->item_keranjang_exists || $record->item_pesanan_exists)) {
                $issues[] = 'kode_produk · Template yang sudah dipakai tidak boleh dipindahkan.';
            }
        }
        if ($module === 'kolom' && $record && ((int) $record->id_template_kustom !== $references['kode_template']->getKey()
            || $record->nilai_kustom_item_keranjang_exists || $record->nilai_kustom_pesanan_exists)) {
            $issues[] = 'kode · Kolom tidak boleh dipindah atau diubah setelah terpakai.';
        }
        if (in_array($module, ['template', 'kolom'], true) && $input['tipe_masukan'] === 'select' && $this->options($input['opsi']) === []) {
            $issues[] = 'opsi · Masukkan minimal satu pilihan yang tidak kosong.';
        }

        return $issues;
    }

    private function splitChild(string $module, array &$data): array
    {
        if ($module === 'batch') {
            $extra = ['id_produk' => $data['id_produk'] ?? null] + Arr::only($data, ['kuota', 'ketersediaan']);
            $data = Arr::except($data, array_keys($extra));

            return $extra;
        }

        if ($module === 'template' || $module === 'kolom') {
            $options = $data['tipe_masukan'] === 'select' ? $this->options($data['opsi']) : null;
            unset($data['opsi']);
            if ($module === 'template') {
                $extra = ['nama_kolom' => $data['nama_kolom_awal'], 'opsi_pilihan' => $options] + Arr::only($data, ['tipe_masukan', 'wajib']);
                $data = Arr::except($data, ['nama_kolom_awal', 'tipe_masukan', 'wajib']);

                return $extra;
            }
            $data['opsi_pilihan'] = $options;
        }

        return [];
    }

    private function options(?string $raw): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode('|', $raw ?? '')), fn ($value) => $value !== '')));
    }
}
