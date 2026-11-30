<?php

namespace App\Http\Requests\Admin;

use App\Models\Produk;
use Illuminate\Foundation\Http\FormRequest;

class BatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', 'in:UPCOMING,ACTIVE,CLOSED'],
            'products' => ['required', 'array', 'min:1'],
            'products.*.included' => ['nullable', 'boolean'],
            'products.*.kuota' => ['nullable', 'integer', 'min:1'],
            'products.*.ketersediaan' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $products = $this->input('products', []);
            if (!is_array($products)) {
                return;
            }

            $selected = 0;
            foreach ($products as $productId => $settings) {
                if (!is_array($settings)) {
                    continue;
                }

                if (filter_var($settings['included'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                    $selected++;

                    if (!Produk::query()->whereKey($productId)->where('status', 'AKTIF')->exists()) {
                        $validator->errors()->add('products', 'Salah satu produk yang dipilih tidak aktif atau tidak ditemukan.');
                    }

                    if (!isset($settings['kuota']) || !is_numeric($settings['kuota']) || (int) $settings['kuota'] < 1) {
                        $validator->errors()->add("products.{$productId}.kuota", 'Kuota minimal 1 untuk setiap produk yang dipilih.');
                    }
                }
            }

            if ($selected === 0) {
                $validator->errors()->add('products', 'Pilih minimal satu produk untuk batch ini.');
            }
        });
    }
}
