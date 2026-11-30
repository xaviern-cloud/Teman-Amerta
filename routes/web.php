<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\GuidebookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\BatchController;
use App\Http\Controllers\Admin\CustomFieldController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Models\Kategori;
use App\Models\Produk;
use App\Models\Pesanan;
use App\Models\Pembayaran;
use App\Http\Controllers\starter;
use App\Http\Middleware\IsAdmin;

/*
|--------------------------------------------------------------------------
| 1. ROUTE PUBLIK / UMUM
|--------------------------------------------------------------------------
*/
Route::get('/', [ProductController::class, 'home'])->name('home');

Route::get('/pesanan', [OrderController::class, 'index'])->name('home.pesanan');
Route::get('/lacak_pesanan', [OrderController::class, 'index'])->name('orders.track.form');
Route::post('/lacak_pesanan', [OrderController::class, 'track'])->middleware('throttle:10,1')->name('orders.track');

Route::get('/katalog', [ProductController::class, 'index'])->name('pages.catalog.index');

Route::get('/panduan_buku_fakultas', [GuidebookController::class, 'index'])->name('panduan_buku_fakultas');
Route::get('/panduan_buku_fakultas/{templateKustom}/pdf', [GuidebookController::class, 'show'])->name('guidebooks.show');
Route::get('/katalog/{produk}', [ProductController::class, 'show'])->name('pages.catalog.show');
Route::get('/katalog/{produk}/foto', [ProductController::class, 'photo'])->name('pages.catalog.photo');

Route::get('/teman_amerta/starter', [starter::class, 'relay']);


/*
|--------------------------------------------------------------------------
| 2. ROUTE AUTHENTICATION (Custom AuthController)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    // Tampilan Form
    Route::get('/login', [AuthController::class, 'form'])->name('login');

    Route::get('/register', [AuthController::class, 'form'])->name('register');

    // Proses Form
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/register', [AuthController::class, 'register']);
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');


/*
|--------------------------------------------------------------------------
| 3. ROUTE AUTHENTICATED (Wajib Login - Peran Customer & Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth'])->group(function () {

    // Dashboard User Biasa (Customer)
    // Admin diarahkan ke halaman admin, pelanggan melihat dashboard pribadi.
    Route::get('/dashboard', function () {
        if (strtoupper(auth()->user()->peran) === 'ADMIN') {
            return redirect()->route('admin.dashboard');
        }

        $recentOrders = \App\Models\Pesanan::where('id_pengguna', auth()->id())
            ->withCount('itemPesanan')
            ->with(['pembayaran' => fn ($q) => $q->orderByDesc('id_pembayaran')])
            ->orderByDesc('tanggal_pesanan')
            ->take(3)
            ->get();

        return view('dashboard', compact('recentOrders'));
    })->name('dashboard');

    Route::get('/akun/pesanan', [OrderController::class, 'myOrders'])->name('orders.mine');
    Route::get('/akun/pesanan/{pesanan}', [OrderController::class, 'myOrderShow'])->name('orders.mine.show');
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success/{pesanan}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::post('/pesanan/{pesanan}/pembayaran', [PaymentController::class, 'resubmit'])->name('orders.payment.resubmit');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | 4. ROUTE KHUSUS ADMIN (Wajib Login & Peran ADMIN)
    |--------------------------------------------------------------------------
    */
    Route::middleware([IsAdmin::class])->prefix('admin')->name('admin.')->group(function () {

    Route::get('/dashboard', function () {
        $totalProduk = Produk::count();
        $produkAktif = Produk::where('status', 'AKTIF')->count();
        $totalKategori = Kategori::count();
        $totalPesanan = Pesanan::count();
        $perluVerifikasi = Pembayaran::query()
            ->where('status', 'MENUNGGU VERIFIKASI')
            ->whereHas('pesanan', fn ($query) => $query->where('status', 'MENUNGGU VERIFIKASI'))
            ->count();

        return view('admin.dashboard', compact('totalProduk', 'produkAktif', 'totalKategori', 'totalPesanan', 'perluVerifikasi'));
    })->name('dashboard');

    Route::get('/produk', [AdminProductController::class, 'index'])->name('produk.index');
    Route::get('/produk/create', [AdminProductController::class, 'create'])->name('produk.create');
    Route::post('/produk', [AdminProductController::class, 'store'])->name('produk.store');
    Route::get('/produk/{produk}/edit', [AdminProductController::class, 'edit'])->name('produk.edit');
    Route::put('/produk/{produk}', [AdminProductController::class, 'update'])->name('produk.update');
    Route::delete('/produk/{produk}', [AdminProductController::class, 'destroy'])->name('produk.destroy');

    Route::get('/template-kustom', [CustomFieldController::class, 'index'])->name('template-kustom.index');
    Route::get('/template-kustom/create', [CustomFieldController::class, 'create'])->name('template-kustom.create');
    Route::post('/template-kustom', [CustomFieldController::class, 'store'])->name('template-kustom.store');
    Route::get('/template-kustom/{templateKustom}/edit', [CustomFieldController::class, 'edit'])->name('template-kustom.edit');
    Route::put('/template-kustom/{templateKustom}', [CustomFieldController::class, 'update'])->name('template-kustom.update');
    Route::delete('/template-kustom/{templateKustom}', [CustomFieldController::class, 'destroy'])->name('template-kustom.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/export', [AdminOrderController::class, 'export'])->name('pesanan.export');
    Route::get('/pesanan/{pesanan}', [AdminOrderController::class, 'show'])->name('pesanan.show');
    Route::patch('/pesanan/{pesanan}/refund', [AdminOrderController::class, 'recordRefund'])->name('pesanan.refund');
    Route::patch('/pesanan/{pesanan}/status', [AdminOrderController::class, 'updateStatus'])->name('pesanan.status');
    Route::get('/pembayaran', [PaymentVerificationController::class, 'index'])->name('pembayaran.index');
    Route::patch('/pembayaran/{pembayaran}/verifikasi', [PaymentVerificationController::class, 'approve'])->name('pembayaran.approve');
    Route::patch('/pembayaran/{pembayaran}/tolak', [PaymentVerificationController::class, 'reject'])->name('pembayaran.reject');
    Route::get('/pembayaran/{pembayaran}/bukti', [PaymentVerificationController::class, 'downloadProof'])->name('pembayaran.bukti');
    Route::get('/pesanan/dokumen-kustom/{nilai}', [PaymentVerificationController::class, 'downloadCustomFile'])->name('pesanan.dokumen-kustom');

    Route::get('/batch', [BatchController::class, 'index'])->name('batch.index');
    Route::get('/batch/create', [BatchController::class, 'create'])->name('batch.create');
    Route::post('/batch', [BatchController::class, 'store'])->name('batch.store');
    Route::get('/batch/{batch}/edit', [BatchController::class, 'edit'])->name('batch.edit');
    Route::put('/batch/{batch}', [BatchController::class, 'update'])->name('batch.update');
    Route::delete('/batch/{batch}', [BatchController::class, 'destroy'])->name('batch.destroy');

    Route::get('/pengguna', [ProfileController::class, 'index'])->name('pengguna.index');

    // Halaman kategori memakai form tambah dan modal edit di halaman index.
    // Daftarkan hanya aksi yang benar-benar tersedia di CategoryController.
    Route::resource('kategori', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    });
});
