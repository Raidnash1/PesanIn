<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Frontend\OrderController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PesananController;
use App\Http\Controllers\Admin\PengaturanKedaiController;
use App\Http\Controllers\Admin\KasirController;
use App\Http\Controllers\Admin\DapurController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\KaryawanController;
use App\Http\Controllers\Admin\AktivitasController;
use App\Http\Controllers\Frontend\MejaController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Frontend\WelcomeController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\MenuController as FrontendMenuController;
use App\Http\Controllers\Frontend\CategoryController as FrontendCategoryController;
use App\Http\Controllers\Frontend\LanggananController as FrontendLanggananController;
use App\Http\Controllers\SuperAdmin\LanggananController as SuperAdminLanggananController;

Route::get('/', [WelcomeController::class, 'index']);
Route::get('/categories', [FrontendCategoryController::class, 'index'])->name('categories.index');
Route::get('/categories/{category}', [FrontendCategoryController::class, 'show'])->name('categories.show');
Route::get('/menus', [FrontendMenuController::class, 'index'])->name('menus.index');
// Chart
Route::get('/menus/{id}', [FrontendMenuController::class, 'show'])->name('menus.show');

// Pesan dari meja lewat QR (tanpa akun)
Route::prefix('meja/{token}')->name('meja.')->controller(MejaController::class)->group(function () {
    Route::get('/', 'menu')->name('menu');
    Route::post('/pesan', 'pesan')->middleware('throttle:10,1')->name('pesan');
    Route::get('/pesanan/{kode}', 'pesanan')->name('pesanan');
});

// Pelanggan: keranjang, checkout, pembayaran, invoice
Route::middleware('auth:pelanggan')->group(function () {
    Route::get('/cart/{id}', [CartController::class, 'index'])->name('cart');
    Route::post('/carts/add', [CartController::class, 'addToCart'])->name('cart.addToCart');
    Route::post('/carts/update', [CartController::class, 'updateCart'])->name('cart.update');
    Route::post('/carts/remove', [CartController::class, 'removeItem'])->name('cart.remove');
    Route::post('/carts/clear', [CartController::class, 'clearCart'])->name('cart.clear');
    Route::post('/carts/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pembayaran/{kode}', [OrderController::class, 'pembayaran'])->name('pembayaran');
    Route::get('/invoice/{kode}', [OrderController::class, 'invoice'])->name('invoice');
});

// Langganan kedai (dibayar manual, dikonfirmasi superadmin)
Route::get('/langganan', [FrontendLanggananController::class, 'index'])->name('langganan.index');
Route::middleware('auth')->prefix('langganan')->name('langganan.')->controller(FrontendLanggananController::class)->group(function () {
    Route::post('/', 'store')->name('store');
    Route::get('/{langganan}/bayar', 'bayar')->name('bayar');
    Route::post('/{langganan}/bukti', 'unggahBukti')->name('bukti');
    Route::get('/{langganan}/bukti', 'lihatBukti')->name('bukti.lihat');
});

// Superadmin PesanIn
Route::middleware(['auth', 'check.role:superadmin'])->prefix('superadmin')->name('superadmin.')
    ->controller(SuperAdminLanggananController::class)->group(function () {
        Route::get('/', 'index')->name('langganan.index');
        Route::post('/langganan/{langganan}/konfirmasi', 'konfirmasi')->name('langganan.konfirmasi');
        Route::post('/langganan/{langganan}/tolak', 'tolak')->name('langganan.tolak');
        Route::get('/pengaturan', 'pengaturan')->name('pengaturan');
        Route::post('/pengaturan', 'simpanPengaturan')->name('pengaturan.simpan');
    });

// Pesanan & layar dapur: pemilik, kasir, dan dapur
Route::middleware(['auth', 'check.role:1,kasir,dapur'])->group(function () {
    Route::get('/pesanan', [PesananController::class, 'index']);
    Route::get('/pesanan/pembayaran', [PesananController::class, 'pembayaran']);
    Route::get('/pesanan/antri', [PesananController::class, 'antri']);
    Route::get('/pesanan/dimasak', [PesananController::class, 'dimasak']);
    Route::get('/pesanan/selesai', [PesananController::class, 'selesai']);
    Route::post('/ubah-status/{itemId}', [PesananController::class, 'updateStatus'])->name('ubah-status');

    // Layar dapur (Kitchen Display)
    Route::prefix('dapur')->name('dapur.')->controller(DapurController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/tiket', 'tiket')->name('tiket');
        Route::post('/item/{item}', 'majukanItem')->name('item');
        Route::post('/tiket/{kode}', 'prosesTiket')->name('proses');
        Route::get('/tiket/{kode}/cetak', 'cetak')->name('cetak');
        Route::post('/menu/{menu}/tersedia', 'aturMenu')->name('menu');
    });
});

// Kasir (POS) & shift: pemilik dan kasir
Route::middleware(['auth', 'check.role:1,kasir'])->group(function () {
    Route::prefix('kasir')->name('kasir.')->controller(KasirController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/transaksi', 'store')->name('store');
        Route::get('/transaksi/{kode}', 'show')->name('show');
        Route::post('/transaksi/{kode}/item', 'tambahItem')->name('item.store');
        Route::delete('/transaksi/{kode}/item/{item}', 'hapusItem')->name('item.destroy');
        Route::post('/transaksi/{kode}/diskon', 'diskon')->name('diskon');
        Route::post('/transaksi/{kode}/bayar', 'bayar')->name('bayar');
        Route::post('/transaksi/{kode}/batal', 'batal')->name('batal');
        Route::get('/transaksi/{kode}/struk', 'struk')->name('struk');
        Route::post('/transaksi/{kode}/terima', 'terima')->name('terima');
        Route::get('/meja', 'meja')->name('meja');
        Route::get('/notifikasi', 'notifikasi')->name('notifikasi');
    });

    Route::prefix('shift')->name('shift.')->controller(ShiftController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/buka', 'buka')->name('buka');
        Route::get('/{shift}', 'show')->name('show');
        Route::get('/{shift}/cetak', 'cetak')->name('cetak');
        Route::post('/{shift}/kas', 'kas')->name('kas');
        Route::post('/{shift}/tutup', 'tutup')->name('tutup');
    });
});

Route::middleware(['auth', 'check.role:1'])->name('admin.')->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('index');
    Route::resource('/categories', CategoryController::class);
    Route::resource('/menus', MenuController::class);
    Route::get('/tables/qr', [TableController::class, 'qrSemua'])->name('tables.qr.semua');
    Route::get('/tables/{table}/qr', [TableController::class, 'qr'])->name('tables.qr');
    Route::post('/tables/{table}/qr/reset', [TableController::class, 'resetQr'])->name('tables.qr.reset');
    Route::resource('/tables', TableController::class);
    Route::resource('/karyawan', KaryawanController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('/karyawan/{karyawan}/aktif', [KaryawanController::class, 'aktif'])->name('karyawan.aktif');
    Route::get('/shift', [ShiftController::class, 'riwayat'])->name('shift.index');
    Route::get('/aktivitas', [AktivitasController::class, 'index'])->name('aktivitas.index');
    Route::get('/pengaturan', [PengaturanKedaiController::class, 'edit'])->name('pengaturan.edit');
    Route::post('/pengaturan', [PengaturanKedaiController::class, 'update'])->name('pengaturan.update');
    Route::post('/pengaturan/qris', [PengaturanKedaiController::class, 'updateQris'])->name('pengaturan.qris');
});

// Route::middleware(['auth:kedai', 'kedai.admin'])->name('admin.')->prefix('admin')->group(function () {
//     Route::get('/', [AdminController::class, 'index'])->name('index');
//     Route::resource('/categories', CategoryController::class);
//     Route::resource('/menus', MenuController::class);
//     Route::resource('/tables', TableController::class);
//     Route::resource('/reservations', ReservationController::class);
// });

// Bagian User

// Route::get('/profile', [UserController::class, 'userProfile']);
// Route::get('/setting', [UserController::class, 'userSetting']);
// Route::post('/update', [UserController::class, 'userUpdate']);






// transaction
Route::controller(TransactionController::class)->group(function () {
    Route::get("/transaction", "index");
    Route::get("/transaction/add_outcome", "addOutcomeGet")->can("is_admin");
    Route::post("/transaction/add_outcome", "addOutcomePost")->can("is_admin");
    Route::get("/transaction/edit_outcome/{transaction}", "editOutcomeGet")->can("is_admin");
    Route::post("/transaction/edit_outcome/{transaction}", "editOutcomePost")->can("is_admin");
});

require __DIR__ . '/auth.php';
