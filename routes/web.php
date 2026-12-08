<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\SpaceController as AdminSpaceController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderHistoryController;
use App\Http\Controllers\Customer\OrderMenuController;
use App\Http\Controllers\Customer\OrderSpaceController;
use App\Http\Controllers\Customer\PointHistoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('pages.home');
})->name('home');

Route::get('/menu', function () {
    return view('pages.menu');
})->name('menu');

Route::get('/menu/{id}', function ($id) {
    return view('pages.menu-detail', ['id' => (int) $id]);
})->name('menu.show');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');
Route::get('/login', function () {
    return view('auth.login');
})->name('login');
// Sementara tombol Booking diarahkan ke halaman Masuk dulu
Route::get('/booking', function () {
    return redirect()->route('login');
})->name('booking');

Route::get('/coworking', function () {
    return view('pages.coworking');
})->name('coworking');

Route::get('/coworking/{id}', function ($id) {
    return view('pages.coworking-detail', ['id' => (int) $id]);
})->name('coworking.show');

Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/faq', function () {
    return view('pages.faq');
})->name('faq');

// ================= ROUTE DASHBOARD CUSTOMER =================
Route::prefix('dashboard')->group(function () {
    Route::get('/', [CustomerDashboardController::class, 'index'])->name('dashboard');

    Route::get('/pesan-menu', [OrderMenuController::class, 'index'])->name('customer.menu');
    Route::post('/pesan-menu', [OrderMenuController::class, 'store'])->name('customer.menu.store');

    Route::get('/pesan-ruangan', [OrderSpaceController::class, 'index'])->name('customer.spaces');
    Route::get('/pesan-ruangan/{ruangan}', [OrderSpaceController::class, 'show'])->name('customer.spaces.detail');
    Route::post('/pesan-ruangan/{ruangan}', [OrderSpaceController::class, 'store'])->name('customer.spaces.store');
    Route::get('/pesan-ruangan/{ruangan}/add-on', [OrderSpaceController::class, 'addon'])->name('customer.spaces.addon');

    Route::get('/riwayat-pesanan', [OrderHistoryController::class, 'index'])->name('customer.orders');
    Route::post('/riwayat-pesanan/{transaksi}/bayar-qris', [OrderHistoryController::class, 'payQris'])->name('customer.orders.pay');
    Route::post('/riwayat-pesanan/{transaksi}/reschedule', [OrderHistoryController::class, 'reschedule'])->name('customer.orders.reschedule');
    Route::post('/riwayat-pesanan/{transaksi}/refund', [OrderHistoryController::class, 'refund'])->name('customer.orders.refund');

    Route::get('/riwayat-point', [PointHistoryController::class, 'index'])->name('customer.points');
});

// ================= ROUTE DASHBOARD ADMIN =================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/ruangan', [AdminSpaceController::class, 'index'])->name('spaces');
    Route::get('/ruangan/tambah', [AdminSpaceController::class, 'create'])->name('spaces.create');
    Route::post('/ruangan', [AdminSpaceController::class, 'store'])->name('spaces.store');
    Route::get('/ruangan/{ruangan}/edit', [AdminSpaceController::class, 'edit'])->name('spaces.edit');
    Route::put('/ruangan/{ruangan}', [AdminSpaceController::class, 'update'])->name('spaces.update');
    Route::delete('/ruangan/{ruangan}', [AdminSpaceController::class, 'destroy'])->name('spaces.destroy');

    Route::get('/menu-paket', [AdminMenuController::class, 'index'])->name('menus');
    Route::post('/menu-paket/kategori', [AdminMenuController::class, 'storeCategory'])->name('menus.categories.store');
    Route::get('/menu-paket/tambah', [AdminMenuController::class, 'create'])->name('menus.create');
    Route::post('/menu-paket', [AdminMenuController::class, 'store'])->name('menus.store');
    Route::get('/menu-paket/{menu}/edit', [AdminMenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menu-paket/{menu}', [AdminMenuController::class, 'update'])->name('menus.update');
    Route::delete('/menu-paket/{menu}', [AdminMenuController::class, 'destroy'])->name('menus.destroy');

    Route::get('/paket/{paket}/edit', [AdminMenuController::class, 'editPackage'])->name('packages.edit');
    Route::put('/paket/{paket}', [AdminMenuController::class, 'updatePackage'])->name('packages.update');
    Route::delete('/paket/{paket}', [AdminMenuController::class, 'destroyPackage'])->name('packages.destroy');

    Route::get('/fasilitas', fn () => view('admin.facilities'))->name('facilities');
    Route::get('/fasilitas/tambah', fn () => view('admin.facilities-form'))->name('facilities.create');

    Route::get('/pesanan', fn () => view('admin.orders'))->name('orders');
    Route::get('/riwayat-pengajuan', fn () => view('admin.submissions'))->name('submissions');
});

// ================= ROUTE DASHBOARD FINANCE =================
Route::prefix('finance')->name('finance.')->group(function () {
    Route::get('/', fn () => view('finance.dashboard'))->name('dashboard');
    Route::get('/refund', fn () => view('finance.refunds'))->name('refunds');
    Route::get('/transaksi', fn () => view('finance.transactions'))->name('transactions');
    Route::get('/laporan', fn () => view('finance.reports'))->name('reports');
});

// ================= ROUTE DASHBOARD KASIR =================
Route::prefix('kasir')->name('kasir.')->group(function () {
    Route::get('/', fn () => view('kasir.dashboard'))->name('dashboard');
    Route::get('/transaksi-menu', fn () => view('kasir.menu'))->name('menu');
    Route::get('/riwayat-transaksi', fn () => view('kasir.transactions'))->name('transactions');
    Route::get('/perubahan-status', fn () => view('kasir.status'))->name('status');
});

// ================= ROUTE DASHBOARD SUPER ADMIN =================
Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/', fn () => view('superadmin.dashboard'))->name('dashboard');
    Route::get('/akun', fn () => view('superadmin.accounts'))->name('accounts');
    Route::get('/hak-akses', fn () => view('superadmin.permissions'))->name('permissions');
    Route::get('/poin-pajak', fn () => view('superadmin.settings'))->name('settings');
});

// ================= ROUTE DASHBOARD OWNER =================
Route::prefix('owner')->name('owner.')->group(function () {
    Route::get('/', fn () => view('owner.dashboard'))->name('dashboard');
    Route::get('/persetujuan', fn () => view('owner.approvals'))->name('approvals');
    Route::get('/audit-log', fn () => view('owner.audit'))->name('audit');
    Route::get('/laporan-operasional', fn () => view('owner.operational'))->name('operational');
    Route::get('/laporan-keuangan', fn () => view('owner.financial'))->name('financial');
});