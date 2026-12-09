<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomFieldRequest;
use App\Models\KolomKustom;
use App\Models\Produk;
use App\Models\TemplateKustom;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CustomFieldController extends Controller
{
    /** Tampilkan daftar template dan field-nya. */
    public function index(): View
    {
        $templateList = TemplateKustom::query()
            ->with('produk')
            ->withCount('kolomKustom')
            ->orderByDesc('id_template_kustom')
            ->paginate(12);

        return view('admin.template-custom.index', compact('templateList'));
    }

    /** Tampilkan builder template baru. */
    public function create(): View
    {
        return $this->form(new TemplateKustom([
            'tahun' => (int) now()->format('Y'),
            'status' => 'AKTIF',
        ]), collect(), false);
    }

    /** Simpan template beserta field inputnya secara atomik. */
    public function store(CustomFieldRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $fields = $this->normalizeFields($data['fields']);
        unset($data['fields']);

        $privateDisk = (string) config('catalog-images.private_disk', 'local');
        $guidebookPath = $request->file('guidebook')?->store('guidebooks', $privateDisk);
        if ($request->hasFile('guidebook') && !$guidebookPath) {
            throw ValidationException::withMessages(['guidebook' => 'File panduan gagal disimpan. Coba unggah ulang.']);
        }
        $data['guidebook'] = $guidebookPath;

        try {
            $template = DB::transaction(function () use ($data, $fields) {
                $template = TemplateKustom::create($data);
                foreach ($fields as $field) {
                    unset($field['id_kolom_kustom']);
                    $template->kolomKustom()->create($field);
                }

                return $template;
            });
        } catch (Throwable $exception) {
            if ($guidebookPath) {
                Storage::disk($privateDisk)->delete($guidebookPath);
            }

            throw $exception;
        }

        return redirect()->route('admin.template-kustom.index')
            ->with('success', "Template '{$template->nama_template}' berhasil dibuat.");
    }

    /** Tampilkan form edit template dan field-nya. */
    public function edit(TemplateKustom $templateKustom): View
    {
        return $this->form(
            $templateKustom->load(['kolomKustom' => fn ($query) => $query->orderBy('urutan_tampil')]),
            $templateKustom->kolomKustom,
            true,
        );
    }

    /** Perbarui template dan pertahankan field yang telah dipakai transaksi. */
    public function update(CustomFieldRequest $request, TemplateKustom $templateKustom): RedirectResponse
    {
        $data = $request->validated();
        $fields = $this->normalizeFields($data['fields']);
        unset($data['fields']);

        if ((int) $templateKustom->id_produk !== (int) $data['id_produk']
            && ($templateKustom->itemKeranjang()->exists() || $templateKustom->itemPesanan()->exists())) {
            throw ValidationException::withMessages([
                'id_produk' => 'Produk tidak dapat diganti karena template sudah digunakan dalam transaksi.',
            ]);
        }

        $privateDisk = (string) config('catalog-images.private_disk', 'local');
        $newGuidebookPath = $request->file('guidebook')?->store('guidebooks', $privateDisk);
        if ($request->hasFile('guidebook') && !$newGuidebookPath) {
            throw ValidationException::withMessages(['guidebook' => 'File panduan gagal disimpan. Coba unggah ulang.']);
        }

        $oldGuidebookPath = $templateKustom->guidebook;
        if ($newGuidebookPath) {
            $data['guidebook'] = $newGuidebookPath;
        } else {
            unset($data['guidebook']);
        }

        try {
            DB::transaction(function () use ($templateKustom, $data, $fields) {
                $templateKustom->update($data);

                $submittedIds = collect($fields)->pluck('id_kolom_kustom')->filter()->all();
                $removedFields = $templateKustom->kolomKustom()
                    ->whereNotIn('id_kolom_kustom', $submittedIds)
                    ->get();

                foreach ($removedFields as $field) {
                    if ($field->nilaiKustomItemKeranjang()->exists() || $field->nilaiKustomPesanan()->exists()) {
                        throw ValidationException::withMessages([
                            'fields' => "Field '{$field->nama_kolom}' sudah digunakan dan tidak dapat dihapus.",
                        ]);
                    }
                    $field->delete();
                }

                foreach ($fields as $fieldData) {
                    $fieldId = $fieldData['id_kolom_kustom'] ?? null;
                    unset($fieldData['id_kolom_kustom']);

                    if ($fieldId) {
                        $field = $templateKustom->kolomKustom()->whereKey($fieldId)->first();
                        if (!$field) {
                            throw ValidationException::withMessages([
                                'fields' => 'Field yang dikirim bukan bagian dari template ini.',
                            ]);
                        }
                        $field->update($fieldData);
                    } else {
                        $templateKustom->kolomKustom()->create($fieldData);
                    }
                }
            });
        } catch (Throwable $exception) {
            if ($newGuidebookPath) {
                Storage::disk($privateDisk)->delete($newGuidebookPath);
            }

            throw $exception;
        }

        if ($newGuidebookPath && $oldGuidebookPath) {
            Storage::disk($privateDisk)->delete($oldGuidebookPath);
            Storage::disk('public')->delete($oldGuidebookPath);
        }

        return redirect()->route('admin.template-kustom.index')
            ->with('success', "Template '{$templateKustom->nama_template}' berhasil diperbarui.");
    }

    /** Hapus template yang belum dipakai di keranjang atau pesanan. */
    public function destroy(TemplateKustom $templateKustom): RedirectResponse
    {
        if ($templateKustom->itemKeranjang()->exists() || $templateKustom->itemPesanan()->exists()) {
            return back()->with('error', 'Template tidak dapat dihapus karena sudah dipakai pada keranjang atau pesanan.');
        }

        $guidebookPath = $templateKustom->guidebook;
        DB::transaction(fn () => $templateKustom->delete());

        if ($guidebookPath) {
            Storage::disk('public')->delete($guidebookPath);
        }

        return redirect()->route('admin.template-kustom.index')->with('success', 'Template berhasil dihapus.');
    }

    /** Siapkan data view untuk form buat dan edit. */
    private function form(TemplateKustom $template, $fields, bool $isEditing): View
    {
        $produkList = Produk::query()->where('status', 'AKTIF')->orderBy('nama')->get();

        return view('admin.template-custom.create', [
            'template' => $template,
            'produkList' => $produkList,
            'fields' => $fields,
            'isEditing' => $isEditing,
            'formAction' => $isEditing
                ? route('admin.template-kustom.update', $template)
                : route('admin.template-kustom.store'),
        ]);
    }

    /** Normalisasi field builder ke kolom tabel. */
    private function normalizeFields(array $fields): array
    {
        return collect($fields)->map(function ($field, $index) {
            $options = preg_split('/\r\n|\r|\n/', (string) ($field['opsi_pilihan_text'] ?? ''));
            $options = array_values(array_unique(array_filter(array_map('trim', $options), fn ($option) => $option !== '')));

            return [
                'id_kolom_kustom' => $field['id_kolom_kustom'] ?? null,
                'nama_kolom' => trim($field['nama_kolom']),
                'tipe_masukan' => $field['tipe_masukan'],
                'wajib' => filter_var($field['wajib'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'aturan_validasi' => filled($field['aturan_validasi'] ?? null) ? trim($field['aturan_validasi']) : null,
                'urutan_tampil' => $index + 1,
                'petunjuk' => filled($field['petunjuk'] ?? null) ? trim($field['petunjuk']) : null,
                'opsi_pilihan' => $field['tipe_masukan'] === 'select' ? $options : null,
            ];
        })->values()->all();
    }
}
