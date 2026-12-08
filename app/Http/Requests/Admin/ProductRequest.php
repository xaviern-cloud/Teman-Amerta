<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'deskripsi' => ['required', 'string'],
            'status' => ['required', 'in:AKTIF,NONAKTIF'],
            'harga_dasar' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'ketersediaan_dasar' => ['nullable', 'integer', 'min:0'],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=6000,max_height=6000'],
            'hapus_gambar' => ['sometimes', 'boolean'],
            'variants' => ['nullable', 'array', 'max:30'],
            'variants.*.id_varian' => ['nullable', 'integer', 'distinct', 'exists:varian_produk,id_varian'],
            'variants.*.nama' => ['nullable', 'string', 'max:100'],
            'variants.*.harga' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'variants.*.ketersediaan' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $variantNames = [];
            $variants = $this->input('variants', []);

            if (!is_array($variants)) {
                return;
            }

            foreach ($variants as $index => $variant) {
                if (!is_array($variant)) {
                    continue;
                }

                $name = trim((string) ($variant['nama'] ?? ''));
                $price = $variant['harga'] ?? null;

                if ($name !== '') {
                    $normalizedName = mb_strtolower($name);
                    if (in_array($normalizedName, $variantNames, true)) {
                        $validator->errors()->add("variants.{$index}.nama", 'Nama varian tidak boleh sama dalam satu produk.');
                    }
                    $variantNames[] = $normalizedName;
                }

                if ($name !== '' && ($price === null || $price === '')) {
                    $validator->errors()->add("variants.{$index}.harga", 'Harga varian wajib diisi.');
                }

                if ($name === '' && $price !== null && $price !== '') {
                    $validator->errors()->add("variants.{$index}.nama", 'Nama varian wajib diisi jika harga diisi.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'id_kategori.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'gambar.image' => 'File gambar harus berupa gambar.',
            'gambar.max' => 'Ukuran gambar maksimal 4 MB.',
        ];
    }
}
