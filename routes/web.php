<?php

use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\MenuPackageController as AdminMenuPackageController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\SpaceController as AdminSpaceController;
use App\Http\Controllers\Auth\ForgotPasswordOtpController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordPageController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\StaffPasswordResetController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderMenuController;
use App\Http\Controllers\Customer\OrderSpaceController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\PublicCoworkingController;
use App\Http\Controllers\PublicMenuController;
use Illuminate\Support\Facades\Route;

// ================= HALAMAN PUBLIK =================
Route::get('/', fn () => view('pages.home'))->name('home');
Route::get('/menu', [PublicMenuController::class, 'index'])->name('menu');
Route::get('/menu/{id}', [PublicMenuController::class, 'show'])->name('menu.show');
Route::get('/coworking', [PublicCoworkingController::class, 'index'])->name('coworking');
Route::get('/coworking/{id}', [PublicCoworkingController::class, 'show'])->name('coworking.show');
Route::get('/about', fn () => view('pages.about'))->name('about');
Route::get('/faq', fn () => view('pages.faq'))->name('faq');

Route::get('/booking', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->dashboardRouteName());
    }

    return redirect()->route('login')
        ->with('warning', 'Silakan masuk terlebih dahulu untuk melakukan pemesanan ruangan.');
})->name('booking');

// ================= AUTENTIKASI & LUPA PASSWORD OTP =================
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware('throttle:register');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login');

    Route::get('/forgot-password', [ForgotPasswordOtpController::class, 'showRequestForm'])
        ->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordOtpController::class, 'sendOtp'])
        ->middleware('throttle:otp-request')
        ->name('password.email');

    Route::get('/forgot-password/verify', [ForgotPasswordOtpController::class, 'showVerifyForm'])
        ->name('password.otp.form');
    Route::post('/forgot-password/verify', [ForgotPasswordOtpController::class, 'verifyOtp'])
        ->middleware('throttle:otp-verify')
        ->name('password.otp.verify');

    Route::get('/reset-password', [ForgotPasswordOtpController::class, 'showResetForm'])
        ->name('password.reset.form');
    Route::post('/reset-password', [ForgotPasswordOtpController::class, 'resetPassword'])
        ->name('password.update');
});

// ================= AKSI TERAUTENTIKASI UMUM =================
Route::middleware(['auth', 'active.account'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profil/ubah-password', [PasswordPageController::class, 'show'])
        ->name('password.change');

    Route::post('/staff/{pengguna}/reset-password', [StaffPasswordResetController::class, 'update'])
        ->middleware('role:owner,superadmin')
        ->name('staff.password.reset');
});

// ================= ROUTE DASHBOARD CUSTOMER (PELANGGAN) =================
Route::middleware(['auth', 'active.account', 'role:pelanggan'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/pesan-menu', [OrderMenuController::class, 'index'])->name('customer.menu');
    Route::post('/dashboard/pesan-menu', [OrderMenuController::class, 'store'])->name('customer.menu.store');
    Route::get('/dashboard/pesan-ruangan', [OrderSpaceController::class, 'index'])->name('customer.spaces');
    Route::get('/dashboard/pesan-ruangan/{id}', [OrderSpaceController::class, 'show'])->name('customer.spaces.detail');
    Route::get('/dashboard/pesan-ruangan/{id}/availability', [OrderSpaceController::class, 'availability'])->name('customer.spaces.availability');
    Route::post('/dashboard/pesan-ruangan/{id}', [OrderSpaceController::class, 'store'])
        ->middleware('throttle:booking')
        ->name('customer.spaces.store');
    Route::get('/dashboard/pesan-ruangan/{id}/add-on', [OrderSpaceController::class, 'addons'])->name('customer.spaces.addon');
    Route::post('/dashboard/pesan-ruangan/hold/{transaksi}/cancel', [OrderSpaceController::class, 'cancelHold'])
        ->name('customer.spaces.cancel-hold');
    Route::get('/dashboard/riwayat-pesanan', [CustomerDashboardController::class, 'history'])->name('customer.orders');
    Route::get('/dashboard/riwayat-point', [CustomerDashboardController::class, 'points'])->name('customer.points');
});

// ================= ROUTE DASHBOARD ADMIN =================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active.account', 'role:admin'])->group(function () {
    Route::get('/', fn () => view('admin.dashboard'))->name('dashboard');

    Route::get('/ruangan', [AdminSpaceController::class, 'index'])->name('spaces');
    Route::get('/ruangan/tambah', fn () => view('admin.spaces-form'))->name('spaces.create');
    Route::patch('/ruangan/{ruangan}/nonaktifkan', [AdminSpaceController::class, 'deactivate'])->name('spaces.deactivate');
    Route::patch('/ruangan/{ruangan}/aktifkan', [AdminSpaceController::class, 'activate'])->name('spaces.activate');

    Route::get('/menu-paket', [AdminMenuPackageController::class, 'index'])->name('menus');
    Route::get('/menu-paket/tambah', fn () => view('admin.menus-form'))->name('menus.create');
    Route::get('/menu-paket/menu/{menu}/edit', [AdminMenuPackageController::class, 'editMenu'])->name('menus.edit');
    Route::put('/menu-paket/menu/{menu}', [AdminMenuPackageController::class, 'updateMenu'])->name('menus.update');
    Route::get('/menu-paket/paket/{paket}/edit', [AdminMenuPackageController::class, 'editPackage'])->name('packages.edit');
    Route::put('/menu-paket/paket/{paket}', [AdminMenuPackageController::class, 'updatePackage'])->name('packages.update');

    Route::get('/fasilitas', [AdminFacilityController::class, 'index'])->name('facilities');
    Route::get('/fasilitas/tambah', fn () => view('admin.facilities-form'))->name('facilities.create');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders');
    Route::get('/riwayat-pengajuan', fn () => view('admin.submissions'))->name('submissions');
});

// ================= ROUTE DASHBOARD FINANCE =================
Route::prefix('finance')->name('finance.')->middleware(['auth', 'active.account', 'role:finance'])->group(function () {
    Route::get('/', [FinanceController::class, 'dashboard'])->name('dashboard');
    Route::get('/refund', [FinanceController::class, 'refunds'])->name('refunds');
    Route::get('/transaksi', [FinanceController::class, 'transactions'])->name('transactions');
    Route::get('/laporan', [FinanceController::class, 'reports'])->name('reports');
});

// ================= ROUTE DASHBOARD KASIR =================
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'active.account', 'role:kasir'])->group(function () {
    Route::get('/', fn () => view('kasir.dashboard'))->name('dashboard');
    Route::get('/transaksi-menu', fn () => view('kasir.menu'))->name('menu');
    Route::get('/riwayat-transaksi', fn () => view('kasir.transactions'))->name('transactions');
    Route::get('/perubahan-status', fn () => view('kasir.status'))->name('status');
});

// ================= ROUTE DASHBOARD SUPER ADMIN =================
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'active.account', 'role:superadmin'])->group(function () {
    Route::get('/', fn () => view('superadmin.dashboard'))->name('dashboard');
    Route::get('/akun', fn () => view('superadmin.accounts'))->name('accounts');
    Route::get('/hak-akses', fn () => view('superadmin.permissions'))->name('permissions');
    Route::get('/poin-pajak', fn () => view('superadmin.settings'))->name('settings');
});

// ================= ROUTE DASHBOARD OWNER =================
Route::prefix('owner')->name('owner.')->middleware(['auth', 'active.account', 'role:owner'])->group(function () {
    Route::get('/', fn () => view('owner.dashboard'))->name('dashboard');
    Route::get('/persetujuan', fn () => view('owner.approvals'))->name('approvals');
    Route::get('/audit-log', fn () => view('owner.audit'))->name('audit');
    Route::get('/laporan-operasional', fn () => view('owner.operational'))->name('operational');
    Route::get('/laporan-keuangan', fn () => view('owner.financial'))->name('financial');
});
