<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(Request $request): View
    {
        if ($productId = $request->integer('produk')) {
            $product = Produk::where('status', 'AKTIF')->findOrFail($productId);
            $request->session()->put('url.intended', route('pages.catalog.show', ['produk' => $product] + \App\Support\CatalogNavigation::detailParams($request)) . '#pesan');
        }

        return view($request->routeIs('register') ? 'auth.register' : 'auth.login');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $customerRole = Role::query()->where('kode', Role::CUSTOMER)->firstOrFail();

        $user = Pengguna::create([
            'nama' => $request->nama,
            'email' => $request->email,
            'no_hp' => $request->no_hp,
            'role_id' => $customerRole->id,
            'peran' => $customerRole->kode,
            'password' => Hash::make($request->password),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('pages.catalog.index'));
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        if (!Auth::attempt($request->validated(), $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        if ($request->user()?->isAdmin()) {
            $request->session()->forget('url.intended');

            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('pages.catalog.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
