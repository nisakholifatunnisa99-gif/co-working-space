<?php

use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderMenuController;
use App\Http\Controllers\Customer\OrderSpaceController;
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
    Route::get('/pesan-ruangan/{id}', fn ($id) => view('customer.order-space-detail', ['id' => (int) $id]))->name('customer.spaces.detail');
    Route::get('/pesan-ruangan/{id}/add-on', fn ($id) => view('customer.order-space-addon', ['id' => (int) $id]))->name('customer.spaces.addon');
    Route::get('/riwayat-pesanan', fn () => view('customer.order-history'))->name('customer.orders');
    Route::get('/riwayat-point', fn () => view('customer.point-history'))->name('customer.points');
});

// ================= ROUTE DASHBOARD ADMIN =================
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');

    Route::get('/ruangan', fn () => view('admin.spaces'))->name('spaces');
    Route::get('/ruangan/tambah', fn () => view('admin.spaces-form'))->name('spaces.create');

    Route::get('/menu-paket', fn () => view('admin.menus'))->name('menus');
    Route::get('/menu-paket/tambah', fn () => view('admin.menus-form'))->name('menus.create');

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
