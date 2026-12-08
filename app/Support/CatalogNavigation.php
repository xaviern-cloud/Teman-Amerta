<?php

namespace App\Support;

use Illuminate\Http\Request;

class CatalogNavigation
{
    /** Keep the search and page when opening a product or returning from login. */
    public static function detailParams(Request $request): array
    {
        $input = $request->query('filter');
        $filters = collect(is_array($input) ? $input : [])
            ->only(['q', 'pilihan', 'kategori', 'jenis', 'urut', 'tersedia', 'tampilan', 'jumlah'])
            ->filter(fn ($value) => is_string($value) && mb_strlen($value) <= 100)->all();

        return array_filter([
            'filter' => $filters,
            'halaman' => $request->integer('halaman') > 1 ? $request->integer('halaman') : null,
            'varian' => $request->integer('varian') ?: null,
        ]);
    }
}
