<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Jika belum login sama sekali
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        // 2. Periksa peran melalui relasi role (dengan fallback kolom peran selama masa peralihan)
        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        // 3. Jika bukan ADMIN
        return response()->view('akses_ditolak', [], 403);
    }
}
