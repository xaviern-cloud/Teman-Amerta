<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\GuidebookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomRequestController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CustomRequestController as AdminCustomRequestController;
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
Route::get('/pengajuan-custom', [CustomRequestController::class, 'index'])->name('custom-requests.index');
Route::get('/cari', \App\Http\Controllers\WebsiteSearchController::class)->middleware('throttle:90,1')->name('website.search');
Route::get('/ulasan/{ulasan}/foto', [ReviewController::class, 'photo'])->name('reviews.photo');
Route::get('/katalog/{produk}', [ProductController::class, 'show'])->name('pages.catalog.show');
Route::get('/katalog/{produk}/foto', [ProductController::class, 'photo'])->name('pages.catalog.photo');

Route::get('/teman_amerta/starter', [starter::class, 'relay']);
Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->middleware('throttle:60,1')->name('webhooks.midtrans');
Route::post('/api/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])->middleware('throttle:60,1')->name('api.webhooks.midtrans');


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
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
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
        if (auth()->user()->isAdmin()) {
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
    Route::get('/akun/pesanan/dokumen-kustom/{nilai}', [OrderController::class, 'downloadCustomFile'])->name('orders.custom-file.download');
    Route::get('/akun/pesanan/{pesanan}', [OrderController::class, 'myOrderShow'])->name('orders.mine.show');
    Route::post('/akun/pesanan/{pesanan}/ulasan', [ReviewController::class, 'store'])->middleware('throttle:12,1')->name('orders.reviews.store');
    Route::delete('/akun/pesanan/{pesanan}/ulasan/{ulasan}', [ReviewController::class, 'destroy'])->middleware('throttle:12,1')->name('orders.reviews.destroy');
    Route::get('/akun/feedback', [\App\Http\Controllers\FeedbackController::class, 'index'])->name('orders.feedback.index');
    Route::post('/akun/pesanan/{pesanan}/feedback', [\App\Http\Controllers\FeedbackController::class, 'store'])->middleware('throttle:8,1')->name('orders.feedback.store');
    Route::post('/pengajuan-custom', [CustomRequestController::class, 'store'])->name('custom-requests.store');
    Route::get('/pengajuan-custom/{pengajuan}', [CustomRequestController::class, 'show'])->name('custom-requests.show');
    Route::post('/pengajuan-custom/{pengajuan}/pesan', [CustomRequestController::class, 'storeMessage'])->name('custom-requests.messages.store');
    Route::get('/pengajuan-custom/{pengajuan}/referensi', [CustomRequestController::class, 'downloadReference'])->name('custom-requests.reference');
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/items', [CartController::class, 'store'])->name('cart.items.store');
    Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.items.update');
    Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.items.destroy');
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/checkout/success/{pesanan}', [CheckoutController::class, 'success'])->name('checkout.success');
    Route::post('/pesanan/{pesanan}/pembayaran', [PaymentController::class, 'resubmit'])->name('orders.payment.resubmit');
    Route::post('/pesanan/{pesanan}/pembayaran/midtrans', [PaymentController::class, 'initiateMidtrans'])->middleware('throttle:12,1')->name('orders.payment.midtrans');
    Route::post('/pesanan/{pesanan}/pembayaran/midtrans/refresh', [PaymentController::class, 'refreshMidtrans'])->middleware('throttle:12,1')->name('orders.payment.midtrans.refresh');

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

    Route::redirect('/', '/admin/dashboard');

    Route::controller(\App\Http\Controllers\Admin\CatalogImportController::class)
        ->prefix('impor')->name('import.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/template/{modul}/{format}', 'download')->name('download');
            Route::post('/preview', 'upload')->middleware('throttle:12,1,catalog-import-upload')->name('upload');
            Route::get('/preview/{token}', 'preview')->name('preview');
            Route::get('/preview/{token}/error', 'errors')->name('errors');
            Route::post('/preview/{token}/konfirmasi', 'confirm')->middleware('throttle:12,1,catalog-import-confirm')->name('confirm');
        });

    Route::get('/dashboard', function () {
        $totalProduk = Produk::count();
        $produkAktif = Produk::where('status', 'AKTIF')->count();
        $totalKategori = Kategori::count();
        $totalPesanan = Pesanan::count();
        $perluVerifikasi = Pembayaran::query()
            ->where('status', 'MENUNGGU VERIFIKASI')
            ->whereHas('pesanan', fn ($query) => $query->where('status', 'MENUNGGU VERIFIKASI'))
            ->count();

        $storageStats = [
            'product_cloudinary' => Produk::whereNotNull('gambar_public_id')->count(),
            'product_local' => Produk::whereNotNull('gambar')->whereNull('gambar_public_id')->count(),
            'personalization_files' => \App\Models\NilaiKustomPesanan::whereNotNull('referensi_berkas')->count(),
            'guidebook_files' => \App\Models\TemplateKustom::whereNotNull('guidebook')->count(),
            'request_attachments' => \App\Models\PengajuanCustom::whereNotNull('referensi_desain')->count(),
            'temp_files' => count(\Illuminate\Support\Facades\Storage::disk('temp')->allFiles()),
            'public_provider' => config('catalog-images.provider', 'local'),
            'private_disk' => config('catalog-images.private_disk', 'local'),
        ];

        return view('admin.dashboard', compact('totalProduk', 'produkAktif', 'totalKategori', 'totalPesanan', 'perluVerifikasi', 'storageStats'));
    })->name('dashboard');

    Route::get('/produk/analitik', [AdminProductController::class, 'analytics'])->name('produk.analytics');
    Route::controller(\App\Http\Controllers\Admin\CustomerExperienceController::class)
        ->prefix('pengalaman')->name('pengalaman.')->group(function () {
            Route::get('/', 'overview')->name('overview');
            Route::get('/ulasan', 'reviews')->name('reviews');
            Route::patch('/ulasan/{ulasan}', 'moderate')->middleware('throttle:30,1')->name('moderate');
            Route::get('/feedback', 'feedback')->name('feedback');
            Route::patch('/feedback/{feedback}', 'updateFeedback')->name('update-feedback');
        });
    Route::resource('produk', AdminProductController::class)->except(['show']);

    Route::get('/template-kustom', [CustomFieldController::class, 'index'])->name('template-kustom.index');
    Route::get('/template-kustom/create', [CustomFieldController::class, 'create'])->name('template-kustom.create');
    Route::post('/template-kustom', [CustomFieldController::class, 'store'])->name('template-kustom.store');
    Route::get('/template-kustom/{templateKustom}/edit', [CustomFieldController::class, 'edit'])->name('template-kustom.edit');
    Route::put('/template-kustom/{templateKustom}', [CustomFieldController::class, 'update'])->name('template-kustom.update');
    Route::delete('/template-kustom/{templateKustom}', [CustomFieldController::class, 'destroy'])->name('template-kustom.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('pesanan.index');
    Route::get('/pesanan/rekap', [AdminOrderController::class, 'recap'])->name('pesanan.rekap');
    Route::get('/pesanan/export', [AdminOrderController::class, 'export'])->name('pesanan.export');
    Route::post('/pesanan/bulk-download', [AdminOrderController::class, 'bulkDownload'])->name('pesanan.bulk-download');
    Route::get('/pesanan/{pesanan}', [AdminOrderController::class, 'show'])->name('pesanan.show');
    Route::get('/pesanan/{pesanan}/dokumen-zip', [AdminOrderController::class, 'downloadOrderZip'])->name('pesanan.zip');
    Route::patch('/pesanan/{pesanan}/refund', [AdminOrderController::class, 'recordRefund'])->name('pesanan.refund');
    Route::patch('/pesanan/{pesanan}/status', [AdminOrderController::class, 'updateStatus'])->name('pesanan.status');
    Route::get('/pembayaran', [PaymentVerificationController::class, 'index'])->name('pembayaran.index');
    Route::put('/pembayaran/metode', [PaymentVerificationController::class, 'updateMethod'])->name('pembayaran.method.update');
    Route::post('/pembayaran/{pembayaran}/sync', [PaymentVerificationController::class, 'syncMidtrans'])->middleware('throttle:30,1')->name('pembayaran.sync');
    Route::post('/pembayaran/{pembayaran}/reconcile', [PaymentVerificationController::class, 'resolveReconciliation'])->name('pembayaran.reconcile');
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

    Route::get('/pengajuan-custom', [AdminCustomRequestController::class, 'index'])->name('pengajuan-custom.index');
    Route::get('/pengajuan-custom/{pengajuan}', [AdminCustomRequestController::class, 'show'])->name('pengajuan-custom.show');
    Route::patch('/pengajuan-custom/{pengajuan}', [AdminCustomRequestController::class, 'update'])->name('pengajuan-custom.update');
    Route::post('/pengajuan-custom/{pengajuan}/pesan', [AdminCustomRequestController::class, 'storeMessage'])->name('pengajuan-custom.messages.store');
    Route::get('/pengajuan-custom/{pengajuan}/referensi', [AdminCustomRequestController::class, 'downloadReference'])->name('pengajuan-custom.reference');
    Route::post('/faq', [AdminCustomRequestController::class, 'storeFaq'])->name('faq.store');
    Route::delete('/faq/{faq}', [AdminCustomRequestController::class, 'destroyFaq'])->name('faq.destroy');

    // Halaman kategori memakai form tambah dan modal edit di halaman index.
    // Daftarkan hanya aksi yang benar-benar tersedia di CategoryController.
    Route::resource('kategori', CategoryController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    });
});
