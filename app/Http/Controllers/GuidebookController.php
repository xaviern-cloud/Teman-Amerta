<?php

namespace App\Http\Controllers;

use App\Models\TemplateKustom;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuidebookController extends Controller
{
    public function index(): View
    {
        $groups = TemplateKustom::query()->with('produk')
            ->where('status', 'AKTIF')->whereHas('produk', fn ($q) => $q->where('status', 'AKTIF'))
            ->whereNotNull('guidebook')->orderBy('fakultas')->orderByDesc('tahun')->orderBy('nama_template')
            ->get()->filter(fn ($template) => $template->hasGuidebookFile())
            ->groupBy(fn ($template) => trim((string) $template->fakultas) ?: 'Panduan umum');

        return view('pages.guidebook.index', compact('groups'));
    }

    public function show(TemplateKustom $templateKustom): StreamedResponse
    {
        abort_unless($templateKustom->status === 'AKTIF' && $templateKustom->produk?->status === 'AKTIF'
            && $templateKustom->hasGuidebookFile(), 404);

        return Storage::disk($templateKustom->guidebookDisk())->response($templateKustom->guidebook,
            'panduan-' . $templateKustom->getKey() . '.pdf',
            ['Content-Type' => 'application/pdf', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-cache']);
    }
}
