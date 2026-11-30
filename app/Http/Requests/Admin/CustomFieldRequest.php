<?php

namespace App\Http\Requests\Admin;

use App\Models\Produk;
use Illuminate\Foundation\Http\FormRequest;

class CustomFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'nama_template' => ['required', 'string', 'max:150'],
            'jenis_template' => ['required', 'string', 'max:20'],
            'fakultas' => ['nullable', 'string', 'max:150'],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'status' => ['required', 'in:AKTIF,NONAKTIF'],
            'guidebook' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'fields' => ['required', 'array', 'min:1', 'max:30'],
            'fields.*.id_kolom_kustom' => ['nullable', 'integer', 'exists:kolom_kustom,id_kolom_kustom'],
            'fields.*.nama_kolom' => ['required', 'string', 'max:150'],
            'fields.*.tipe_masukan' => ['required', 'in:text,textarea,number,email,date,select,file'],
            'fields.*.wajib' => ['nullable', 'boolean'],
            'fields.*.aturan_validasi' => ['nullable', 'string', 'max:255'],
            'fields.*.urutan_tampil' => ['nullable', 'integer', 'min:0', 'max:32767'],
            'fields.*.petunjuk' => ['nullable', 'string', 'max:255'],
            'fields.*.opsi_pilihan_text' => ['nullable', 'string', 'max:4000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $productId = $this->input('id_produk');
            if ($productId && !Produk::query()->whereKey($productId)->where('status', 'AKTIF')->exists()) {
                $validator->errors()->add('id_produk', 'Pilih produk yang masih aktif.');
            }

            $fields = $this->input('fields', []);
            if (!is_array($fields)) {
                return;
            }

            $names = [];
            foreach ($fields as $index => $field) {
                if (!is_array($field)) {
                    continue;
                }

                $name = mb_strtolower(trim((string) ($field['nama_kolom'] ?? '')));
                if ($name !== '' && in_array($name, $names, true)) {
                    $validator->errors()->add("fields.{$index}.nama_kolom", 'Nama field tidak boleh duplikat dalam satu template.');
                }
                if ($name !== '') {
                    $names[] = $name;
                }

                if (($field['tipe_masukan'] ?? null) === 'select') {
                    $options = preg_split('/\r\n|\r|\n/', (string) ($field['opsi_pilihan_text'] ?? ''));
                    if (!array_filter(array_map('trim', $options))) {
                        $validator->errors()->add("fields.{$index}.opsi_pilihan_text", 'Tipe pilihan wajib memiliki minimal satu opsi.');
                    }
                }
            }
        });
    }
}
