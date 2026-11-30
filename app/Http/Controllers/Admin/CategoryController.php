<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Tampilkan daftar kategori dengan pencarian nama, urutan stabil, pagination, dan jumlah produk.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $kategori = Kategori::query()
            ->withCount('produk')
            ->when($search !== '', function ($query) use ($search) {
                $literal = strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']);
                $query->whereRaw("lower(nama) like ? escape '!'", ['%' . $literal . '%']);
            })
            ->orderBy('nama')
            ->orderBy('id_kategori')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategori.index', compact('kategori', 'search'));
    }

    /**
     * Simpan kategori baru ke database.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'      => 'required|string|max:100|unique:kategori,nama',
            'deskripsi' => 'nullable|string',
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique'   => 'Nama kategori sudah digunakan.',
            'nama.max'      => 'Nama kategori maksimal 100 karakter.',
        ]);

        Kategori::create($validated);

        return redirect()->route('admin.kategori.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    /**
     * Update kategori yang sudah ada.
     */
    public function update(Request $request, $id)
    {
        $kategori = Kategori::findOrFail($id);
        $primaryKey = $kategori->getKeyName();

        $validated = $request->validate([
            'nama'      => "required|string|max:100|unique:kategori,nama,{$id},{$primaryKey}",
            'deskripsi' => 'nullable|string',
        ], [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.unique'   => 'Nama kategori sudah digunakan.',
            'nama.max'      => 'Nama kategori maksimal 100 karakter.',
        ]);

        $kategori->update($validated);

        return redirect()->route('admin.kategori.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    /**
     * Hapus kategori dari database (dengan proteksi FR-36).
     */
    public function destroy($id)
    {
        $kategori = Kategori::withCount('produk')->findOrFail($id);

        if ($kategori->produk_count > 0) {
            return redirect()->back()
                ->with('error', "Gagal menghapus! Kategori '{$kategori->nama}' masih memiliki {$kategori->produk_count} produk terhubung.");
        }

        $kategori->delete();

        return redirect()->route('admin.kategori.index')
            ->with('success', 'Kategori berhasil dihapus.');
    }
}
