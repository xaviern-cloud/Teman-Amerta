<?php

namespace App\Http\Controllers;

use App\Models\FeedbackLayanan;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->isCustomer(), 403);
        $feedback = FeedbackLayanan::query()->with('pesanan')
            ->whereHas('pesanan', fn ($order) => $order->where('id_pengguna', $request->user()->getKey()))
            ->latest()->orderByDesc('id')->paginate(12);

        return view('pages.order.feedback-history', compact('feedback'));
    }

    public function store(Request $request, Pesanan $pesanan): RedirectResponse
    {
        abort_unless($request->user()->isCustomer(), 403);
        abort_unless((int) $pesanan->id_pengguna === (int) $request->user()->getKey(), 404);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'aspek' => ['nullable', 'array:'.implode(',', array_keys(FeedbackLayanan::ASPEK))],
            'aspek.*' => ['nullable', 'integer', 'between:1,5'],
            'pengalaman' => ['nullable', 'string', 'max:1000'],
            'kritik' => ['nullable', 'string', 'max:1000'],
            'saran' => ['nullable', 'string', 'max:1000'],
        ]);
        $data['aspek'] = array_filter($data['aspek'] ?? []);

        DB::transaction(function () use ($data, $pesanan) {
            $order = Pesanan::query()->lockForUpdate()->findOrFail($pesanan->getKey());
            if (! Pesanan::query()->whereKey($order->getKey())->eligibleForFeedback()->exists()) {
                throw ValidationException::withMessages(['feedback' => 'Feedback tersedia untuk pesanan selesai dengan pembayaran terverifikasi dan tanpa refund.']);
            }
            $feedback = $order->feedbackLayanan()->firstOrNew();
            $feedback->fill($data);
            if ($feedback->isDirty()) {
                $feedback->status = 'SUBMITTED';
                $feedback->tanggapan = null;
                $feedback->save();
            }
        });

        return back()->with('success', 'Feedback layanan disimpan.');
    }
}
