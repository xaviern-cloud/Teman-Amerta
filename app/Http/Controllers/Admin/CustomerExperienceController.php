<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackLayanan;
use App\Models\Produk;
use App\Models\UlasanProduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerExperienceController extends Controller
{
    public function reviews(Request $request): View
    {
        $filters = $request->validate([
            'produk' => ['nullable', 'integer', 'exists:produk,id_produk'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'status' => ['nullable', 'in:PUBLISHED,HIDDEN'],
            'q' => ['nullable', 'string', 'max:100'],
            'periode' => ['nullable', 'in:7,30'],
            'urut' => ['nullable', 'in:terlama,terbaru'],
        ]);

        $query = UlasanProduk::query()->with(['produk', 'pengguna', 'itemPesanan', 'pesanan' => fn ($order) =>
            $order->withExists(['pembayaran as pembayaran_valid' => fn ($payment) => $payment->where('status', 'TERVERIFIKASI')])]);
        foreach (['produk' => 'id_produk', 'rating' => 'rating', 'status' => 'status'] as $key => $column) {
            if (filled($filters[$key] ?? null)) {
                $query->where($column, $filters[$key]);
            }
        }
        if (filled($filters['q'] ?? null)) {
            $term = '%'.strtr(mb_strtolower($filters['q']), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($review) => $review->whereRaw("lower(judul) like ? escape '!'", [$term])
                ->orWhereRaw("lower(komentar) like ? escape '!'", [$term])
                ->orWhereHas('produk', fn ($product) => $product->whereRaw("lower(nama) like ? escape '!'", [$term])));
        }
        if (! empty($filters['periode'])) {
            $query->where('created_at', '>=', now()->subDays((int) $filters['periode']));
        }
        $direction = ($filters['urut'] ?? null) === 'terlama' ? 'asc' : 'desc';
        $reviews = $query->orderBy('created_at', $direction)->orderBy('id_ulasan', $direction)->paginate(15)->withQueryString();
        $products = Produk::orderBy('nama')->get(['id_produk', 'nama']);

        return view('admin.pengalaman.reviews', compact('reviews', 'products', 'filters'));
    }

    public function moderate(Request $request, UlasanProduk $ulasan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:PUBLISHED,HIDDEN'],
            'alasan' => ['required', 'string', 'min:10', 'max:470'],
            'kategori' => ['required', 'in:spam,privasi,pelecehan,tidak-relevan,pelanggaran,pemulihan'],
        ]);
        if (($data['status'] === 'PUBLISHED') !== ($data['kategori'] === 'pemulihan')) {
            throw \Illuminate\Validation\ValidationException::withMessages(['kategori' => 'Pilih alasan yang sesuai dengan tindakan moderasi.']);
        }

        DB::transaction(function () use ($request, $ulasan, $data) {
            $review = UlasanProduk::query()->lockForUpdate()->findOrFail($ulasan->getKey());
            if ($review->status === $data['status']) {
                return;
            }
            $moderator = $request->user()->getKey();
            $reason = $data['kategori'].': '.$data['alasan'];
            $review->forceFill([
                'status' => $data['status'], 'alasan_moderasi' => $reason,
                'moderator_id' => $moderator, 'dimoderasi_pada' => now(),
            ])->save();
            DB::table('moderasi_ulasan')->insert([
                'id_ulasan' => $review->getKey(), 'moderator_id' => $moderator,
                'status' => $data['status'], 'alasan' => $reason, 'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Moderasi ulasan disimpan.');
    }

    public function feedback(Request $request): View
    {
        $filters = $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'status' => ['nullable', 'in:SUBMITTED,REVIEWED,RESOLVED'],
            'periode' => ['nullable', 'in:7,30'],
        ]);
        $feedback = FeedbackLayanan::with('pesanan.pengguna')
            ->when($filters['rating'] ?? null, fn ($query, $rating) => $query->where('rating', $rating))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['periode'] ?? null, fn ($query, $days) => $query->where('created_at', '>=', now()->subDays((int) $days)))
            ->latest()->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.pengalaman.feedback', compact('feedback', 'filters'));
    }

    public function updateFeedback(Request $request, FeedbackLayanan $feedback): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:REVIEWED,RESOLVED'],
            'tanggapan' => ['nullable', 'string', 'max:1000'],
        ]);
        $feedback->forceFill($data)->save();

        return back()->with('success', 'Tindak lanjut feedback disimpan.');
    }

    public function overview(): View
    {
        $published = UlasanProduk::published();
        $distribution = (clone $published)->selectRaw('rating, COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $ranking = Produk::query()->withCount(['ulasan as review_count' => fn ($query) => $query->published()])
            ->withAvg(['ulasan as review_avg' => fn ($query) => $query->published()], 'rating');
        $ranking = DB::query()->fromSub($ranking, 'peringkat')->where('review_count', '>=', 3);

        return view('admin.pengalaman.overview', [
            'metrics' => [
                'Total ulasan' => UlasanProduk::count(),
                'Ulasan publik terverifikasi' => $distribution->sum(),
                'Ulasan disembunyikan' => UlasanProduk::where('status', 'HIDDEN')->count(),
                'Rata-rata rating produk' => (clone $published)->avg('rating'),
                'Total feedback layanan' => FeedbackLayanan::count(),
                'Rata-rata kepuasan layanan' => FeedbackLayanan::avg('rating'),
                'Feedback belum ditinjau' => FeedbackLayanan::where('status', 'SUBMITTED')->count(),
            ],
            'distribution' => $distribution,
            'rankings' => [
                'Rating produk tertinggi' => (clone $ranking)->orderByDesc('review_avg')->orderByDesc('review_count')->orderBy('id_produk')->limit(5)->get(),
                'Rating produk terendah' => $ranking->orderBy('review_avg')->orderByDesc('review_count')->orderBy('id_produk')->limit(5)->get(),
            ],
            'recent' => FeedbackLayanan::with('pesanan')->latest()->orderByDesc('id')->limit(5)->get(),
        ]);
    }
}
