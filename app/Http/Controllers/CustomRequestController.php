<?php

namespace App\Http\Controllers;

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
    /** Tampilkan halaman FAQ publik serta formulir & riwayat pengajuan custom Maba. */
    public function index(Request $request): View
    {
        $faqs = Faq::query()
            ->where('aktif', true)
            ->orderBy('urutan')
            ->orderBy('id_faq')
            ->get();

        $myRequests = $request->user()
            ? PengajuanCustom::query()
                ->where('id_pengguna', $request->user()->getKey())
                ->withCount('pesan')
                ->latest('created_at')
                ->paginate(10)
            : collect();

        return view('pages.custom-request.index', compact('faqs', 'myRequests'));
    }

    /** Simpan pengajuan produk custom baru dari Maba. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_produk' => ['required', 'string', 'min:3', 'max:150'],
            'kategori_usulan' => ['nullable', 'string', 'max:100'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:2000'],
            'jumlah_estimasi' => ['required', 'integer', 'min:1', 'max:10000'],
            'referensi_desain' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'nama_produk.required' => 'Nama produk yang diajukan wajib diisi.',
            'nama_produk.min' => 'Nama produk minimal 3 karakter.',
            'deskripsi.required' => 'Deskripsi kebutuhan & spesifikasi wajib diisi.',
            'deskripsi.min' => 'Deskripsi minimal 10 karakter.',
            'jumlah_estimasi.required' => 'Perkiraan jumlah wajib diisi.',
            'referensi_desain.mimes' => 'Referensi desain harus berupa JPG, PNG, WebP, atau PDF.',
            'referensi_desain.max' => 'Ukuran file referensi maksimal 5 MB.',
        ]);

        $path = $request->hasFile('referensi_desain')
            ? $request->file('referensi_desain')->store('custom-requests', 'local')
            : null;

        $pengajuan = PengajuanCustom::create([
            'id_pengguna' => $request->user()->getKey(),
            'nama_produk' => trim($data['nama_produk']),
            'kategori_usulan' => filled($data['kategori_usulan'] ?? null) ? trim($data['kategori_usulan']) : null,
            'deskripsi' => trim($data['deskripsi']),
            'jumlah_estimasi' => (int) $data['jumlah_estimasi'],
            'referensi_desain' => $path,
            'status' => 'DIAJUKAN',
        ]);

        return redirect()->route('custom-requests.show', $pengajuan)
            ->with('success', 'Pengajuan produk custom berhasil dikirim. Gunakan kolom chat di bawah untuk berdiskusi dengan panitia.');
    }

    /** Tampilkan detail pengajuan custom & kolom chat milik pembuatnya. */
    public function show(Request $request, PengajuanCustom $pengajuan): View
    {
        abort_unless((int) $pengajuan->id_pengguna === (int) $request->user()->getKey(), 404);

        $pengajuan->load(['ditinjauOleh', 'pesan.pengguna']);

        return view('pages.custom-request.show', compact('pengajuan'));
    }

    /** Kirim pesan chat baru pada pengajuan custom milik sendiri. */
    public function storeMessage(Request $request, PengajuanCustom $pengajuan): RedirectResponse
    {
        abort_unless((int) $pengajuan->id_pengguna === (int) $request->user()->getKey(), 404);

        $data = $request->validate([
            'pesan' => ['required', 'string', 'min:1', 'max:2000'],
        ], [
            'pesan.required' => 'Pesan tidak boleh kosong.',
        ]);

        PesanPengajuan::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_pengguna' => $request->user()->getKey(),
            'pesan' => trim($data['pesan']),
            'is_admin' => false,
        ]);

        return redirect()->route('custom-requests.show', $pengajuan)
            ->with('success', 'Pesan berhasil dikirim.');
    }

    /** Unduh berkas referensi desain milik pengaju. */
    public function downloadReference(Request $request, PengajuanCustom $pengajuan): StreamedResponse
    {
        abort_unless((int) $pengajuan->id_pengguna === (int) $request->user()->getKey(), 404);
        abort_unless($pengajuan->referensi_desain && Storage::disk('local')->exists($pengajuan->referensi_desain), 404);

        return Storage::disk('local')->download($pengajuan->referensi_desain);
    }
}
