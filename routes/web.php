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
use App\Http\Controllers\FaqContactController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\GuestOrderController;
use App\Http\Controllers\Kasir\DashboardController as KasirDashboardController;
use App\Http\Controllers\Kasir\KasirController;
use App\Http\Controllers\Owner\ApprovalController as OwnerApprovalController;
use App\Http\Controllers\Owner\FinancialReportController as OwnerFinancialReportController;
use App\Http\Controllers\Owner\OperationalReportController as OwnerOperationalReportController;
use App\Http\Controllers\Owner\OwnerController;
use App\Http\Controllers\PublicCoworkingController;
use App\Http\Controllers\PublicMenuController;
use App\Http\Controllers\SuperAdmin\SuperAdminController;
use App\Http\Controllers\TableQrController;
use Illuminate\Support\Facades\Route;

// ================= HALAMAN PUBLIK =================
Route::get('/', fn () => view('pages.home'))->name('home');
Route::get('/menu', [PublicMenuController::class, 'index'])->name('menu');
Route::get('/menu/{id}', [PublicMenuController::class, 'show'])->name('menu.show');
Route::get('/coworking', [PublicCoworkingController::class, 'index'])->name('coworking');
Route::get('/coworking/{id}', [PublicCoworkingController::class, 'show'])->name('coworking.show');
Route::get('/about', fn () => view('pages.about'))->name('about');
Route::get('/faq', fn () => view('pages.faq'))->name('faq');
Route::post('/faq/kontak', [FaqContactController::class, 'store'])
    ->middleware('throttle:faq-contact')
    ->name('faq.contact.store');
Route::get('/syarat-ketentuan', fn () => view('pages.terms'))->name('terms');

// ================= PEMESANAN TAMU (TANPA LOGIN, LOGIN SAAT PEMBAYARAN) & QR MEJA =================
Route::get('/pesan/menu', [GuestOrderController::class, 'menu'])->name('guest.order.menu');
Route::post('/pesan/menu/checkout', [GuestOrderController::class, 'checkoutMenu'])
    ->middleware('throttle:booking')
    ->name('guest.order.menu.checkout');
Route::get('/pesan/ruangan/{id}', [GuestOrderController::class, 'space'])->name('guest.order.space');
Route::get('/pesan/ruangan/{id}/availability', [GuestOrderController::class, 'spaceAvailability'])->name('guest.order.space.availability');
Route::post('/pesan/ruangan/{id}/checkout', [GuestOrderController::class, 'checkoutSpace'])
    ->middleware('throttle:booking')
    ->name('guest.order.space.checkout');
Route::post('/pesan/batal-draf', [GuestOrderController::class, 'cancelDraft'])
    ->name('guest.order.cancel-draft');

Route::get('/scan-meja', [TableQrController::class, 'scanner'])->name('table.qr.scanner');
Route::post('/scan-meja/resolve', [TableQrController::class, 'resolveScan'])
    ->middleware('throttle:60,1')
    ->name('table.qr.resolve');
Route::get('/meja/{tableCode}/pesan', [TableQrController::class, 'enter'])->name('table.qr.enter');

Route::get('/booking', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->dashboardRouteName());
    }

    return redirect()->route('guest.order.menu');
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
        ->middleware('permission:registrasi_profil,U')
        ->name('password.change');

    Route::post('/staff/{pengguna}/reset-password', [StaffPasswordResetController::class, 'update'])
        ->middleware('role:owner,superadmin')
        ->name('staff.password.reset');
});

// ================= ROUTE DASHBOARD CUSTOMER (PELANGGAN) =================
Route::middleware(['auth', 'active.account', 'role:pelanggan'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/pesan-menu', [OrderMenuController::class, 'index'])
        ->middleware('permission:katalog_pemesanan_mandiri,R')
        ->name('customer.menu');
    Route::post('/dashboard/pesan-menu', [OrderMenuController::class, 'store'])
        ->middleware('permission:katalog_pemesanan_mandiri,C')
        ->name('customer.menu.store');
    Route::get('/dashboard/pesan-ruangan', [OrderSpaceController::class, 'index'])
        ->middleware('permission:katalog_pemesanan_mandiri,R')
        ->name('customer.spaces');
    Route::get('/dashboard/pesan-ruangan/{id}', [OrderSpaceController::class, 'show'])
        ->middleware('permission:katalog_pemesanan_mandiri,R')
        ->name('customer.spaces.detail');
    Route::get('/dashboard/pesan-ruangan/{id}/availability', [OrderSpaceController::class, 'availability'])
        ->middleware('permission:katalog_pemesanan_mandiri,R')
        ->name('customer.spaces.availability');
    Route::post('/dashboard/pesan-ruangan/{id}', [OrderSpaceController::class, 'store'])
        ->middleware(['permission:katalog_pemesanan_mandiri,C', 'throttle:booking'])
        ->name('customer.spaces.store');
    Route::get('/dashboard/pesan-ruangan/{id}/add-on', [OrderSpaceController::class, 'addons'])
        ->middleware('permission:katalog_pemesanan_mandiri,R')
        ->name('customer.spaces.addon');
    Route::post('/dashboard/pesan-ruangan/hold/{transaksi}/cancel', [OrderSpaceController::class, 'cancelHold'])
        ->middleware('permission:riwayat_transaksi_pribadi,U')
        ->name('customer.spaces.cancel-hold');
    Route::get('/bookings/{transaksi}/pay', [BookingPaymentController::class, 'pay'])
        ->middleware('permission:riwayat_transaksi_pribadi,R')
        ->name('customer.bookings.pay');
    Route::post('/bookings/{transaksi}/apply-points', [BookingPaymentController::class, 'applyPoints'])
        ->middleware('permission:riwayat_transaksi_pribadi,U')
        ->name('customer.bookings.apply-points');
    Route::post('/bookings/{transaksi}/sync-status', [BookingPaymentController::class, 'syncStatus'])
        ->middleware('permission:riwayat_transaksi_pribadi,U')
        ->name('customer.bookings.sync-status');
    Route::post('/bookings/{transaksi}/simulate', [BookingPaymentController::class, 'simulate'])
        ->middleware('permission:riwayat_transaksi_pribadi,U')
        ->name('customer.bookings.simulate');
    Route::get('/dashboard/bookings/{transaksi}/receipt', [BookingPaymentController::class, 'receipt'])
        ->middleware('permission:riwayat_transaksi_pribadi,R')
        ->name('customer.bookings.receipt');
    Route::get('/dashboard/riwayat-pesanan', [OrderHistoryController::class, 'index'])
        ->middleware('permission:riwayat_transaksi_pribadi,R')
        ->name('customer.orders');
    Route::get('/dashboard/riwayat-point', [PointHistoryController::class, 'index'])
        ->middleware('permission:riwayat_transaksi_pribadi,R')
        ->name('customer.points');
});

// ================= ROUTE DASHBOARD ADMIN =================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active.account', 'role:admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/ruangan', [AdminSpaceController::class, 'index'])->middleware('permission:manajemen_ruangan,R')->name('spaces');
    Route::get('/ruangan/tambah', [AdminSpaceController::class, 'create'])->middleware('permission:manajemen_ruangan,C')->name('spaces.create');
    Route::post('/ruangan', [AdminSpaceController::class, 'store'])->middleware('permission:manajemen_ruangan,C')->name('spaces.store');
    Route::get('/ruangan/{ruangan}/edit', [AdminSpaceController::class, 'edit'])->middleware('permission:manajemen_ruangan,U')->name('spaces.edit');
    Route::put('/ruangan/{ruangan}', [AdminSpaceController::class, 'update'])->middleware('permission:manajemen_ruangan,U')->name('spaces.update');
    Route::patch('/ruangan/{ruangan}/nonaktifkan', [AdminSpaceController::class, 'deactivate'])->middleware('permission:manajemen_ruangan,U')->name('spaces.deactivate');
    Route::patch('/ruangan/{ruangan}/aktifkan', [AdminSpaceController::class, 'activate'])->middleware('permission:manajemen_ruangan,U')->name('spaces.activate');
    Route::delete('/ruangan/{ruangan}', [AdminSpaceController::class, 'destroy'])->middleware('permission:manajemen_ruangan,D')->name('spaces.destroy');

    Route::get('/menu-paket', [AdminMenuController::class, 'index'])->middleware('permission:manajemen_menu_paket,R')->name('menus');
    Route::get('/menu-paket/tambah', [AdminMenuController::class, 'create'])->middleware('permission:manajemen_menu_paket,C')->name('menus.create');
    Route::post('/kategori-menu', [AdminMenuController::class, 'storeCategory'])->middleware('permission:manajemen_kategori,C')->name('categories.store');
    Route::post('/menu-paket/menu', [AdminMenuController::class, 'storeMenu'])->middleware('permission:manajemen_menu_paket,C')->name('menus.store');
    Route::get('/menu-paket/menu/{menu}/edit', [AdminMenuController::class, 'editMenu'])->middleware('permission:manajemen_menu_paket,U')->name('menus.edit');
    Route::put('/menu-paket/menu/{menu}', [AdminMenuController::class, 'updateMenu'])->middleware('permission:manajemen_menu_paket,U')->name('menus.update');
    Route::delete('/menu-paket/menu/{menu}', [AdminMenuController::class, 'destroyMenu'])->middleware('permission:manajemen_menu_paket,D')->name('menus.destroy');
    Route::post('/menu-paket/paket', [AdminMenuController::class, 'storePackage'])->middleware('permission:manajemen_menu_paket,C')->name('packages.store');
    Route::get('/menu-paket/paket/{paketMenu}/edit', [AdminMenuController::class, 'editPackage'])->middleware('permission:manajemen_menu_paket,U')->name('packages.edit');
    Route::put('/menu-paket/paket/{paketMenu}', [AdminMenuController::class, 'updatePackage'])->middleware('permission:manajemen_menu_paket,U')->name('packages.update');
    Route::delete('/menu-paket/paket/{paketMenu}', [AdminMenuController::class, 'destroyPackage'])->middleware('permission:manajemen_menu_paket,D')->name('packages.destroy');

    Route::get('/fasilitas', [AdminFacilityController::class, 'index'])->middleware('permission:manajemen_fasilitas,R')->name('facilities');
    Route::get('/fasilitas/tambah', [AdminFacilityController::class, 'create'])->middleware('permission:manajemen_fasilitas,C')->name('facilities.create');
    Route::post('/fasilitas', [AdminFacilityController::class, 'store'])->middleware('permission:manajemen_fasilitas,C')->name('facilities.store');
    Route::get('/fasilitas/{fasilitas}/edit', [AdminFacilityController::class, 'edit'])->middleware('permission:manajemen_fasilitas,U')->name('facilities.edit');
    Route::put('/fasilitas/{fasilitas}', [AdminFacilityController::class, 'update'])->middleware('permission:manajemen_fasilitas,U')->name('facilities.update');
    Route::delete('/fasilitas/{fasilitas}', [AdminFacilityController::class, 'destroy'])->middleware('permission:manajemen_fasilitas,D')->name('facilities.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->middleware('permission:manajemen_pesanan,R')->name('orders');
    Route::get('/pesanan/{transaksi}/struk', [AdminOrderController::class, 'receipt'])->middleware('permission:manajemen_pesanan,R')->name('orders.receipt');
    Route::get('/qr-meja', [TableQrController::class, 'adminIndex'])->name('table-qr');
    Route::get('/riwayat-pengajuan', [AdminSubmissionController::class, 'index'])
        ->middleware('permission:manajemen_ruangan|manajemen_menu_paket|manajemen_fasilitas|laporan_operasional,R')
        ->name('submissions');
});

// ================= ROUTE DASHBOARD FINANCE =================
Route::prefix('finance')->name('finance.')->middleware(['auth', 'active.account', 'role:finance'])->group(function () {
    Route::get('/', [FinanceController::class, 'dashboard'])->name('dashboard');
    Route::get('/refund', [FinanceController::class, 'refunds'])->middleware('permission:verifikasi_pembayaran_refund,R')->name('refunds');
    Route::patch('/refund/{refund}/approve', [FinanceController::class, 'approveRefund'])->middleware('permission:verifikasi_pembayaran_refund,A')->name('refunds.approve');
    Route::patch('/refund/{refund}/reject', [FinanceController::class, 'rejectRefund'])->middleware('permission:verifikasi_pembayaran_refund,A')->name('refunds.reject');
    Route::get('/transaksi', [FinanceController::class, 'transactions'])->middleware('permission:verifikasi_pembayaran_refund,R')->name('transactions');
    Route::get('/transaksi/export/pdf', [FinanceController::class, 'exportTransactionsPdf'])
        ->middleware(['permission:verifikasi_pembayaran_refund,R', 'throttle:report-export'])
        ->name('transactions.export.pdf');
    Route::get('/transaksi/export/excel', [FinanceController::class, 'exportTransactionsExcel'])
        ->middleware(['permission:verifikasi_pembayaran_refund,R', 'throttle:report-export'])
        ->name('transactions.export.excel');
    Route::get('/laporan', [FinanceController::class, 'reports'])->middleware('permission:laporan_keuangan,R')->name('reports');
    Route::get('/laporan/export/pdf', [FinanceController::class, 'exportReportsPdf'])
        ->middleware(['permission:laporan_keuangan,R', 'throttle:report-export'])
        ->name('reports.export.pdf');
    Route::get('/laporan/export/excel', [FinanceController::class, 'exportReportsExcel'])
        ->middleware(['permission:laporan_keuangan,R', 'throttle:report-export'])
        ->name('reports.export.excel');
});

// ================= ROUTE DASHBOARD KASIR =================
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'active.account', 'role:kasir'])->group(function () {
    Route::get('/', [KasirDashboardController::class, 'index'])->name('dashboard');
    Route::get('/transaksi-menu', [KasirController::class, 'menu'])->middleware('permission:transaksi_pos,R')->name('menu');
    Route::post('/transaksi-menu/checkout/draft', [KasirController::class, 'saveMenuCheckoutDraft'])
        ->middleware(['permission:transaksi_pos,C', 'throttle:kasir-pos'])
        ->name('menu.checkout.draft');
    Route::get('/transaksi-menu/checkout', [KasirController::class, 'menuCheckout'])->middleware('permission:transaksi_pos,R')->name('menu.checkout');
    Route::post('/transaksi-menu/checkout', [KasirController::class, 'storeMenuOrder'])
        ->middleware(['permission:transaksi_pos,C', 'throttle:kasir-pos'])
        ->name('menu.store');

    Route::get('/transaksi-ruangan', [KasirController::class, 'rooms'])->middleware('permission:transaksi_pos,R')->name('rooms');
    Route::get('/transaksi-ruangan/{ruangan}/availability', [KasirController::class, 'roomAvailability'])
        ->middleware(['permission:transaksi_pos,R', 'throttle:kasir-search'])
        ->name('rooms.availability');
    Route::post('/transaksi-ruangan', [KasirController::class, 'storeRoomOrder'])
        ->middleware(['permission:transaksi_pos,C', 'throttle:kasir-pos'])
        ->name('rooms.store');

    Route::get('/pelanggan/search', [KasirController::class, 'searchMembers'])
        ->middleware(['permission:transaksi_pos,R', 'throttle:kasir-search'])
        ->name('members.search');
    Route::get('/struk/{transaksi}', [KasirController::class, 'receipt'])->middleware('permission:transaksi_pos,R')->name('receipt');

    Route::get('/riwayat-transaksi', [KasirController::class, 'transactions'])->middleware('permission:transaksi_pos,R')->name('transactions');

    Route::get('/perubahan-status', [KasirController::class, 'status'])->middleware('permission:manajemen_pesanan,R')->name('status');
    Route::patch('/perubahan-status/menu/{transaksi}', [KasirController::class, 'updateMenuStatus'])
        ->middleware(['permission:manajemen_pesanan,U', 'throttle:kasir-pos'])
        ->name('status.menu.update');
    Route::patch('/perubahan-status/ruangan/{transaksi}', [KasirController::class, 'updateRoomStatus'])
        ->middleware(['permission:manajemen_pesanan,U', 'throttle:kasir-pos'])
        ->name('status.room.update');
});

// ================= ROUTE DASHBOARD SUPER ADMIN =================
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'active.account', 'role:superadmin'])->group(function () {
    Route::get('/', [SuperAdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/akun', [SuperAdminController::class, 'accounts'])->middleware('permission:pengaturan_sistem,R')->name('accounts');
    Route::post('/akun', [SuperAdminController::class, 'storeAccount'])->middleware('permission:pengaturan_sistem,C')->name('accounts.store');
    Route::put('/akun/{pengguna}', [SuperAdminController::class, 'updateAccount'])->middleware('permission:pengaturan_sistem,U')->name('accounts.update');
    Route::delete('/akun/{pengguna}', [SuperAdminController::class, 'destroyAccount'])->middleware('permission:pengaturan_sistem,D')->name('accounts.destroy');
    Route::get('/hak-akses', [SuperAdminController::class, 'permissions'])->middleware('permission:pengaturan_sistem,R')->name('permissions');
    Route::put('/hak-akses', [SuperAdminController::class, 'updatePermissions'])->middleware('permission:pengaturan_sistem,U')->name('permissions.update');
    Route::post('/hak-akses/reset', [SuperAdminController::class, 'resetPermissions'])->middleware('permission:pengaturan_sistem,U')->name('permissions.reset');
    Route::get('/poin-pajak', [SuperAdminController::class, 'settings'])->middleware('permission:pengaturan_sistem,R')->name('settings');
    Route::put('/poin-pajak', [SuperAdminController::class, 'updateSettings'])->middleware('permission:pengaturan_sistem,U')->name('settings.update');
});

// ================= ROUTE DASHBOARD OWNER =================
Route::prefix('owner')->name('owner.')->middleware(['auth', 'active.account', 'role:owner'])->group(function () {
    Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');
    Route::get('/persetujuan', [OwnerApprovalController::class, 'index'])
        ->middleware('permission:manajemen_ruangan|manajemen_menu_paket|manajemen_fasilitas,R|A')
        ->name('approvals');
    Route::patch('/persetujuan/{permintaanPersetujuan}/approve', [OwnerApprovalController::class, 'approve'])
        ->middleware('permission:manajemen_ruangan|manajemen_menu_paket|manajemen_fasilitas,R|A')
        ->name('approvals.approve');
    Route::patch('/persetujuan/{permintaanPersetujuan}/reject', [OwnerApprovalController::class, 'reject'])
        ->middleware('permission:manajemen_ruangan|manajemen_menu_paket|manajemen_fasilitas,R|A')
        ->name('approvals.reject');
    Route::get('/audit-log', [OwnerController::class, 'audit'])
        ->middleware('permission:pengaturan_sistem,R')
        ->name('audit');
    Route::get('/laporan-operasional', [OwnerOperationalReportController::class, 'index'])
        ->middleware('permission:laporan_operasional,R')
        ->name('operational');
    Route::get('/laporan-operasional/export/pdf', [OwnerOperationalReportController::class, 'exportPdf'])
        ->middleware(['permission:laporan_operasional,R', 'throttle:report-export'])
        ->name('operational.export.pdf');
    Route::get('/laporan-operasional/export/excel', [OwnerOperationalReportController::class, 'exportExcel'])
        ->middleware(['permission:laporan_operasional,R', 'throttle:report-export'])
        ->name('operational.export.excel');
    Route::get('/laporan-keuangan', [OwnerFinancialReportController::class, 'index'])
        ->middleware('permission:laporan_keuangan,R')
        ->name('financial');
    Route::get('/laporan-keuangan/export/pdf', [OwnerFinancialReportController::class, 'exportPdf'])
        ->middleware(['permission:laporan_keuangan,R', 'throttle:report-export'])
        ->name('financial.export.pdf');
    Route::get('/laporan-keuangan/export/excel', [OwnerFinancialReportController::class, 'exportExcel'])
        ->middleware(['permission:laporan_keuangan,R', 'throttle:report-export'])
        ->name('financial.export.excel');
});
