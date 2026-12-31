<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\StockController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Kasir\OrderController as KasirOrderController;
use App\Http\Controllers\Kasir\PaymentController as KasirPaymentController;
use App\Http\Controllers\Kasir\WalkInOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

// Katalog untuk pelanggan (boleh dilihat tanpa login)
Route::get('/', [CatalogController::class, 'index'])->name('home');
Route::get('/menu/{product}', [CatalogController::class, 'show'])->name('catalog.show');

// Hanya untuk tamu (belum login)
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Keranjang pelanggan (FR-08), disimpan di session
Route::middleware(['auth', 'role:pelanggan'])->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/{product}', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/keranjang/{key}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{key}', [CartController::class, 'destroy'])->name('cart.destroy');
    Route::delete('/keranjang', [CartController::class, 'clear'])->name('cart.clear');

    // Checkout (FR-09)
    Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');

    // Riwayat & pembatalan pesanan pelanggan (FR-11)
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');

    // Unggah bukti bayar QRIS/transfer (FR-10)
    Route::post('/pesanan/{order}/bukti', [PaymentController::class, 'upload'])->name('payments.upload');
});

// Lihat gambar bukti bayar (pemilik pesanan atau kasir/admin, dicek di controller)
Route::get('/pembayaran/{payment}/bukti', [PaymentController::class, 'proof'])->middleware('auth')->name('payments.proof');

// Struk digital (FR-13): pemilik pesanan atau kasir/admin, dicek di controller
Route::get('/struk/{order}', [ReceiptController::class, 'show'])->middleware('auth')->name('receipts.show');

// Panel kasir (admin juga boleh, lihat hasRole di model User)
Route::middleware(['auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', fn () => view('kasir.dashboard'))->name('dashboard');

    // Verifikasi pembayaran (FR-10)
    Route::get('pembayaran', [KasirPaymentController::class, 'index'])->name('payments.index');
    Route::patch('pembayaran/{payment}/setujui', [KasirPaymentController::class, 'approve'])->name('payments.approve');
    Route::patch('pembayaran/{payment}/tolak', [KasirPaymentController::class, 'reject'])->name('payments.reject');

    // Pesanan masuk & status (FR-11)
    Route::get('pesanan', [KasirOrderController::class, 'index'])->name('orders.index');
    Route::get('pesanan/{order}', [KasirOrderController::class, 'show'])->name('orders.show');
    Route::patch('pesanan/{order}/status', [KasirOrderController::class, 'advance'])->name('orders.advance');
    Route::patch('pesanan/{order}/batal', [KasirOrderController::class, 'cancel'])->name('orders.cancel');

    // Pesanan walk-in (FR-12)
    Route::get('walk-in', [WalkInOrderController::class, 'create'])->name('walkin.create');
    Route::post('walk-in', [WalkInOrderController::class, 'store'])->name('walkin.store');
});

// Panel admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');

    Route::resource('users', UserController::class)->except(['show', 'destroy']);
    Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    Route::resource('categories', CategoryController::class)->except(['show']);

    Route::resource('products', ProductController::class)->except(['show']);
    Route::patch('products/{id}/restore', [ProductController::class, 'restore'])->name('products.restore');

    // Harga & stok (FR-07)
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('stock/logs', [StockController::class, 'logs'])->name('stock.logs');
    Route::get('stock/{product}', [StockController::class, 'edit'])->name('stock.edit');
    Route::patch('stock/{product}/price', [StockController::class, 'updatePrice'])->name('stock.price');
    Route::post('stock/{product}/adjust', [StockController::class, 'adjust'])->name('stock.adjust');

    // Laporan penjualan (FR-13)
    Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
});

// Foto produk saat disimpan di Vercel Blob. Hanya folder products/, bukti bayar tidak ikut terbuka.
if (config('filesystems.disks.public.driver') === 'vercel-blob') {
    Route::get('/storage/products/{file}', ProductImageController::class)
        ->where('file', '[A-Za-z0-9._-]+')
        ->withoutMiddleware('web')
        ->name('products.image');
}
