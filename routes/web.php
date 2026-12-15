<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FacilityController as AdminFacilityController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\SpaceController as AdminSpaceController;
use App\Http\Controllers\Admin\SubmissionController as AdminSubmissionController;
use App\Http\Controllers\Auth\ForgotPasswordOtpController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordPageController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\StaffPasswordResetController;
use App\Http\Controllers\Customer\BookingPaymentController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderHistoryController;
use App\Http\Controllers\Customer\OrderMenuController;
use App\Http\Controllers\Customer\OrderSpaceController;
use App\Http\Controllers\Customer\PointHistoryController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\KasirController;
use App\Http\Controllers\Owner\ApprovalController as OwnerApprovalController;
use App\Http\Controllers\Owner\FinancialReportController as OwnerFinancialReportController;
use App\Http\Controllers\Owner\OperationalReportController as OwnerOperationalReportController;
use App\Http\Controllers\Owner\OwnerController;
use App\Http\Controllers\PublicCoworkingController;
use App\Http\Controllers\PublicMenuController;
use App\Http\Controllers\SuperAdmin\SuperAdminController;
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
    Route::get('/bookings/{transaksi}/pay', [BookingPaymentController::class, 'pay'])
        ->name('customer.bookings.pay');
    Route::post('/bookings/{transaksi}/apply-points', [BookingPaymentController::class, 'applyPoints'])
        ->name('customer.bookings.apply-points');
    Route::post('/bookings/{transaksi}/simulate', [BookingPaymentController::class, 'simulate'])
        ->name('customer.bookings.simulate');
    Route::get('/dashboard/bookings/{transaksi}/receipt', [BookingPaymentController::class, 'receipt'])
        ->name('customer.bookings.receipt');
    Route::get('/dashboard/riwayat-pesanan', [OrderHistoryController::class, 'index'])
        ->name('customer.orders');
    Route::get('/dashboard/riwayat-point', [PointHistoryController::class, 'index'])
        ->name('customer.points');
});

// ================= ROUTE DASHBOARD ADMIN =================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active.account', 'role:admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/ruangan', [AdminSpaceController::class, 'index'])->name('spaces');
    Route::get('/ruangan/tambah', [AdminSpaceController::class, 'create'])->name('spaces.create');
    Route::post('/ruangan', [AdminSpaceController::class, 'store'])->name('spaces.store');
    Route::get('/ruangan/{ruangan}/edit', [AdminSpaceController::class, 'edit'])->name('spaces.edit');
    Route::put('/ruangan/{ruangan}', [AdminSpaceController::class, 'update'])->name('spaces.update');
    Route::patch('/ruangan/{ruangan}/nonaktifkan', [AdminSpaceController::class, 'deactivate'])->name('spaces.deactivate');
    Route::patch('/ruangan/{ruangan}/aktifkan', [AdminSpaceController::class, 'activate'])->name('spaces.activate');
    Route::delete('/ruangan/{ruangan}', [AdminSpaceController::class, 'destroy'])->name('spaces.destroy');

    Route::get('/menu-paket', [AdminMenuController::class, 'index'])->name('menus');
    Route::get('/menu-paket/tambah', [AdminMenuController::class, 'create'])->name('menus.create');
    Route::post('/kategori-menu', [AdminMenuController::class, 'storeCategory'])->name('categories.store');
    Route::post('/menu-paket/menu', [AdminMenuController::class, 'storeMenu'])->name('menus.store');
    Route::get('/menu-paket/menu/{menu}/edit', [AdminMenuController::class, 'editMenu'])->name('menus.edit');
    Route::put('/menu-paket/menu/{menu}', [AdminMenuController::class, 'updateMenu'])->name('menus.update');
    Route::delete('/menu-paket/menu/{menu}', [AdminMenuController::class, 'destroyMenu'])->name('menus.destroy');
    Route::post('/menu-paket/paket', [AdminMenuController::class, 'storePackage'])->name('packages.store');
    Route::get('/menu-paket/paket/{paketMenu}/edit', [AdminMenuController::class, 'editPackage'])->name('packages.edit');
    Route::put('/menu-paket/paket/{paketMenu}', [AdminMenuController::class, 'updatePackage'])->name('packages.update');
    Route::delete('/menu-paket/paket/{paketMenu}', [AdminMenuController::class, 'destroyPackage'])->name('packages.destroy');

    Route::get('/fasilitas', [AdminFacilityController::class, 'index'])->name('facilities');
    Route::get('/fasilitas/tambah', [AdminFacilityController::class, 'create'])->name('facilities.create');
    Route::post('/fasilitas', [AdminFacilityController::class, 'store'])->name('facilities.store');
    Route::get('/fasilitas/{fasilitas}/edit', [AdminFacilityController::class, 'edit'])->name('facilities.edit');
    Route::put('/fasilitas/{fasilitas}', [AdminFacilityController::class, 'update'])->name('facilities.update');
    Route::delete('/fasilitas/{fasilitas}', [AdminFacilityController::class, 'destroy'])->name('facilities.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders');
    Route::get('/riwayat-pengajuan', [AdminSubmissionController::class, 'index'])->name('submissions');
});

// ================= ROUTE DASHBOARD FINANCE =================
Route::prefix('finance')->name('finance.')->middleware(['auth', 'active.account', 'role:finance'])->group(function () {
    Route::get('/', [FinanceController::class, 'dashboard'])->name('dashboard');
    Route::get('/refund', [FinanceController::class, 'refunds'])->name('refunds');
    Route::patch('/refund/{refund}/approve', [FinanceController::class, 'approveRefund'])->name('refunds.approve');
    Route::patch('/refund/{refund}/reject', [FinanceController::class, 'rejectRefund'])->name('refunds.reject');
    Route::get('/transaksi', [FinanceController::class, 'transactions'])->name('transactions');
    Route::get('/laporan', [FinanceController::class, 'reports'])->name('reports');
    Route::get('/laporan/export/pdf', [FinanceController::class, 'exportReportsPdf'])->name('reports.export.pdf');
    Route::get('/laporan/export/excel', [FinanceController::class, 'exportReportsExcel'])->name('reports.export.excel');
});

// ================= ROUTE DASHBOARD KASIR =================
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'active.account', 'role:kasir'])->group(function () {
    Route::get('/', [KasirDashboardController::class, 'index'])->name('dashboard');

    Route::get('/transaksi-menu', [KasirController::class, 'menu'])->name('menu');
    Route::post('/transaksi-menu/checkout/draft', [KasirController::class, 'saveMenuCheckoutDraft'])->name('menu.checkout.draft');
    Route::get('/transaksi-menu/checkout', [KasirController::class, 'menuCheckout'])->name('menu.checkout');
    Route::post('/transaksi-menu/checkout', [KasirController::class, 'storeMenuOrder'])->name('menu.store');

    Route::get('/transaksi-ruangan', [KasirController::class, 'rooms'])->name('rooms');
    Route::get('/transaksi-ruangan/{ruangan}/availability', [KasirController::class, 'roomAvailability'])->name('rooms.availability');
    Route::post('/transaksi-ruangan', [KasirController::class, 'storeRoomOrder'])->name('rooms.store');

    Route::get('/pelanggan/search', [KasirController::class, 'searchMembers'])->name('members.search');
    Route::get('/struk/{transaksi}', [KasirController::class, 'receipt'])->name('receipt');

    Route::get('/riwayat-transaksi', [KasirController::class, 'transactions'])->name('transactions');

    Route::get('/perubahan-status', [KasirController::class, 'status'])->name('status');
    Route::patch('/perubahan-status/menu/{transaksi}', [KasirController::class, 'updateMenuStatus'])->name('status.menu.update');
    Route::patch('/perubahan-status/ruangan/{transaksi}', [KasirController::class, 'updateRoomStatus'])->name('status.room.update');
});

// ================= ROUTE DASHBOARD SUPER ADMIN =================
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'active.account', 'role:superadmin'])->group(function () {
    Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/akun', [SuperAdminController::class, 'accounts'])->name('accounts');
    Route::post('/akun', [SuperAdminController::class, 'storeAccount'])->name('accounts.store');
    Route::put('/akun/{pengguna}', [SuperAdminController::class, 'updateAccount'])->name('accounts.update');
    Route::delete('/akun/{pengguna}', [SuperAdminController::class, 'destroyAccount'])->name('accounts.destroy');
    Route::get('/hak-akses', [SuperAdminController::class, 'permissions'])->name('permissions');
    Route::put('/hak-akses', [SuperAdminController::class, 'updatePermissions'])->name('permissions.update');
    Route::get('/poin-pajak', [SuperAdminController::class, 'settings'])->name('settings');
    Route::put('/poin-pajak', [SuperAdminController::class, 'updateSettings'])->name('settings.update');
});

// ================= ROUTE DASHBOARD OWNER =================
Route::prefix('owner')->name('owner.')->middleware(['auth', 'active.account', 'role:owner'])->group(function () {
    Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('/persetujuan', [OwnerApprovalController::class, 'index'])->name('approvals');
    Route::patch('/persetujuan/{permintaanPersetujuan}/approve', [OwnerApprovalController::class, 'approve'])->name('approvals.approve');
    Route::patch('/persetujuan/{permintaanPersetujuan}/reject', [OwnerApprovalController::class, 'reject'])->name('approvals.reject');
    Route::get('/audit-log', [OwnerController::class, 'audit'])->name('audit');
    Route::get('/laporan-operasional', [OwnerOperationalReportController::class, 'index'])->name('operational');
    Route::get('/laporan-operasional/export/pdf', [OwnerOperationalReportController::class, 'exportPdf'])->name('operational.export.pdf');
    Route::get('/laporan-operasional/export/excel', [OwnerOperationalReportController::class, 'exportExcel'])->name('operational.export.excel');
    Route::get('/laporan-keuangan', [OwnerFinancialReportController::class, 'index'])->name('financial');
    Route::get('/laporan-keuangan/export/pdf', [OwnerFinancialReportController::class, 'exportPdf'])->name('financial.export.pdf');
    Route::get('/laporan-keuangan/export/excel', [OwnerFinancialReportController::class, 'exportExcel'])->name('financial.export.excel');
});
