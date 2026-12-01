<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\PengajuanCustom;
use App\Models\PesanPengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomRequestController extends Controller
{
    /** Tampilkan daftar pengajuan produk custom Maba serta manajemen FAQ. */
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $requests = PengajuanCustom::query()
            ->with('pengguna')
            ->withCount('pesan')
            ->when(in_array($status, PengajuanCustom::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $faqs = Faq::query()->orderBy('urutan')->orderBy('id_faq')->get();

        return view('admin.pengajuan-custom.index', compact('requests', 'faqs', 'status'));
    }

    /** Tampilkan detail pengajuan custom dan kolom chat Admin <-> Maba. */
    public function show(PengajuanCustom $pengajuan): View
    {
        $pengajuan->load(['pengguna', 'ditinjauOleh', 'pesan.pengguna']);

        return view('admin.pengajuan-custom.show', compact('pengajuan'));
    }

    /** Perbarui status tinjauan, estimasi harga, dan catatan admin. */
    public function update(Request $request, PengajuanCustom $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:DIAJUKAN,DITINJAU,DISETUJUI,DITOLAK'],
            'estimasi_harga' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'catatan_admin' => ['nullable', 'string', 'max:2000'],
        ]);

        $pengajuan->update([
            'status' => $data['status'],
            'estimasi_harga' => $data['estimasi_harga'] ?? null,
            'catatan_admin' => filled($data['catatan_admin'] ?? null) ? trim($data['catatan_admin']) : null,
            'ditinjau_oleh' => $request->user()?->getKey(),
            'ditinjau_pada' => now(),
        ]);

        return redirect()->route('admin.pengajuan-custom.show', $pengajuan)
            ->with('success', 'Status pengajuan custom berhasil diperbarui.');
    }

    /** Kirim balasan chat dari Admin ke Maba. */
    public function storeMessage(Request $request, PengajuanCustom $pengajuan): RedirectResponse
    {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'min:1', 'max:2000'],
        ], [
            'pesan.required' => 'Pesan balasan tidak boleh kosong.',
        ]);

        PesanPengajuan::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_pengguna' => $request->user()->getKey(),
            'pesan' => trim($data['pesan']),
            'is_admin' => true,
        ]);

        return redirect()->route('admin.pengajuan-custom.show', $pengajuan)
            ->with('success', 'Balasan chat berhasil dikirim ke Maba.');
    }

    /** Unduh referensi desain yang diunggah Maba. */
    public function downloadReference(PengajuanCustom $pengajuan): StreamedResponse
    {
        abort_unless($pengajuan->referensi_desain && Storage::disk('local')->exists($pengajuan->referensi_desain), 404);

        return Storage::disk('local')->download($pengajuan->referensi_desain);
    }

    /** Tambah pertanyaan FAQ baru untuk halaman Maba. */
    public function storeFaq(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pertanyaan' => ['required', 'string', 'min:5', 'max:255'],
            'jawaban' => ['required', 'string', 'min:5', 'max:2000'],
            'kategori' => ['required', 'string', 'max:80'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        Faq::create([
            'pertanyaan' => trim($data['pertanyaan']),
            'jawaban' => trim($data['jawaban']),
            'kategori' => trim($data['kategori']),
            'urutan' => (int) ($data['urutan'] ?? 0),
            'aktif' => true,
        ]);

        return redirect()->route('admin.pengajuan-custom.index')
            ->with('success', 'FAQ baru berhasil ditambahkan.');
    }

    /** Hapus item FAQ. */
    public function destroyFaq(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('admin.pengajuan-custom.index')
            ->with('success', 'FAQ berhasil dihapus.');
    }
}
