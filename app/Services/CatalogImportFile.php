<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Throwable;
use ZipArchive;

class CatalogImportFile
{
    private const MAX_ROWS = 300;

    public function read(UploadedFile $file, array $columns): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $path = $file->getPathname();
        $mime = $file->getMimeType();

        try {
            $source = match (true) {
                $extension === 'csv' && in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel'], true) => $this->csv($path),
                $extension === 'xlsx' && in_array($mime, ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'], true) => $this->xlsx($path),
                default => throw ValidationException::withMessages(['berkas' => 'Gunakan file CSV UTF-8 atau Excel .xlsx.']),
            };

            $header = null;
            $rows = [];
            foreach ($source as $line => [$values, $formula]) {
                if ($line > 1500 || count($rows) >= self::MAX_ROWS) {
                    throw ValidationException::withMessages(['berkas' => 'Maksimal 300 baris data. Hapus baris kosong yang berlebihan.']);
                }
                if ($header === null) {
                    $header = array_map(fn ($value) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)), $values);
                    if ($formula || count($header) !== count($columns) || array_diff($columns, $header)) {
                        throw ValidationException::withMessages(['berkas' => 'Header harus persis sesuai template. Kolom: '.implode(', ', $columns).'.']);
                    }

                    continue;
                }
                if (! $formula && ! array_filter($values, fn ($value) => $value !== null && $value !== '')) {
                    continue;
                }

                $problem = count($values) > count($header) ? 'Jumlah kolom melebihi header.' : null;
                if ($formula) {
                    $problem = 'Formula Excel tidak diizinkan. Salin dan tempel sebagai nilai.';
                }
                $values = array_slice(array_pad($values, count($header), null), 0, count($header));
                $rows[] = ['line' => $line, 'values' => array_combine($header, $values), 'problem' => $problem];
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['berkas' => 'File belum memiliki baris data.']);
            }

            return $rows;
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['berkas' => 'File gagal dibaca. Simpan ulang sebagai CSV UTF-8 atau XLSX tanpa formula.']);
        }
    }

    private function csv(string $path): iterable
    {
        $stream = fopen($path, 'rb');
        try {
            $first = fgets($stream);
            $split = substr_count($first ?: '', ';') > substr_count($first ?: '', ',') ? ';' : ',';
            rewind($stream);
            $line = 0;
            while (($cells = fgetcsv($stream, escape: '', separator: $split)) !== false) {
                yield ++$line => [$this->normalize($cells), false];
            }
        } finally {
            fclose($stream);
        }
    }

    private function xlsx(string $path): iterable
    {
        $this->inspectArchive($path);
        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);
        $reader->open($path);
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $line => $row) {
                    $formula = false;
                    foreach ($row->getCells() as $cell) {
                        if ($cell instanceof FormulaCell) {
                            $formula = true;
                            break;
                        }
                    }
                    $values = $this->normalize($row->toArray());
                    while ($values !== [] && end($values) === null) {
                        array_pop($values);
                    }
                    yield $line => [$values, $formula];
                }
                break;
            }
        } finally {
            $reader->close();
        }
    }

    private function inspectArchive(string $path): void
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw ValidationException::withMessages(['berkas' => 'File XLSX tidak valid.']);
        }

        try {
            $total = 0;
            for ($i = 0; $i < $archive->numFiles; $i++) {
                $member = $archive->statIndex($i);
                $total += $member['size'];
                $name = $member['name'];
                if ($i >= 100 || $total > 20 * 1024 * 1024
                    || preg_match('~(^/|\.\.|\\\\|externalLinks|vbaProject|embeddings)~i', $name)) {
                    throw ValidationException::withMessages(['berkas' => 'Arsip XLSX terlalu besar atau berisi komponen yang tidak didukung.']);
                }
                if (preg_match('/\.(xml|rels)$/i', $name)) {
                    $xml = $archive->getFromIndex($i);
                    if ($xml === false || ! mb_check_encoding($xml, 'UTF-8') || str_contains($xml, "\0")
                        || preg_match('/<!\s*(DOCTYPE|ENTITY)|TargetMode\s*=\s*[\x22\x27]External/i', $xml)
                        || (str_starts_with($name, 'xl/worksheets/') && preg_match('/<(?:[\w]+:)?(?:c|dimension)\b[^>]*\b(?:r|ref)\s*=\s*[\x22\x27](?:[A-Z]+\d+:)?[A-Z]{3,}\d+/i', $xml))) {
                        throw ValidationException::withMessages(['berkas' => 'Struktur worksheet XLSX tidak didukung. Gunakan template impor.']);
                    }
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function normalize(array $values): array
    {
        return array_map(function ($value) {
            if ($value instanceof DateTimeInterface) {
                return $value->format('Y-m-d');
            }
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }
            if (! is_scalar($value)) {
                return null;
            }
            $text = trim((string) $value);
            if (! mb_check_encoding($text, 'UTF-8') || mb_strlen($text) > 5000 || str_contains($text, "\0")) {
                throw ValidationException::withMessages(['berkas' => 'Salah satu sel bukan teks UTF-8 yang valid atau terlalu panjang.']);
            }

            return $text === '' ? null : $text;
        }, $values);
    }

    public function csvRow($stream, array $values): void
    {
        fputcsv($stream, array_map(function ($value) {
            $text = (string) $value;

            return preg_match('/^[\s\x{FEFF}]*[=+@-]|^[\t\r\n]/u', $text) ? "'".$text : $text;
        }, $values), escape: '');
    }

    public function templateXlsx(array $columns, iterable $guide, iterable $references): void
    {
        $writer = new Writer;
        $writer->openToFile('php://output');
        try {
            $writer->getCurrentSheet()->setName('Data Import');
            $writer->addRow(Row::fromValues($columns));
            $writer->addNewSheetAndMakeItCurrent()->setName('Panduan Pengisian');
            foreach ($guide as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->addNewSheetAndMakeItCurrent()->setName('Referensi Data');
            foreach ($references as $row) {
                $writer->addRow(Row::fromValues($row));
            }
        } finally {
            $writer->close();
        }
    }
}
