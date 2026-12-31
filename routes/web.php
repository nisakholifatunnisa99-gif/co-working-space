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
use App\Http\Controllers\MemberPointController;
use App\Http\Controllers\Owner\ApprovalController as OwnerApprovalController;
use App\Http\Controllers\Owner\FinancialReportController as OwnerFinancialReportController;
use App\Http\Controllers\Owner\OperationalReportController as OwnerOperationalReportController;
use App\Http\Controllers\Owner\OwnerController;
use App\Http\Controllers\Owner\ProductivityReportController as OwnerProductivityReportController;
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

// Device QR Display terpisah (diakses lewat token perangkat dari Kasir)
Route::get('/qr-display', [KasirController::class, 'publicQrDisplay'])->name('qr-display.public');
Route::get('/qr-display/active', [KasirController::class, 'publicQrDisplayActive'])->name('qr-display.public.active');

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
        ->middleware('permission:ubah_password,R|U')
        ->name('password.change');

    Route::post('/staff/{pengguna}/reset-password', [StaffPasswordResetController::class, 'update'])
        ->middleware('role:owner,superadmin')
        ->name('staff.password.reset');

    Route::get('/poin-member', [MemberPointController::class, 'index'])
        ->middleware('permission:poin_member,R,kasir|admin|superadmin|owner,R|C|U|D|A')
        ->name('member-points.index');
    Route::get('/poin-member/{pengguna}/mutasi', [MemberPointController::class, 'history'])
        ->middleware('permission:poin_member,R,kasir|admin|superadmin|owner,R|C|U|D|A')
        ->name('member-points.history');
    Route::post('/poin-member/{pengguna}/adjust', [MemberPointController::class, 'adjust'])
        ->middleware('permission:poin_member,U,kasir|admin|superadmin|owner,U|C|A')
        ->name('member-points.adjust');
});

// ================= ROUTE DASHBOARD CUSTOMER (PELANGGAN) =================
Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])
        ->middleware('permission:beranda_pelanggan,R,pelanggan,R|C|U|D|A')
        ->name('dashboard');
    Route::get('/dashboard/pesan-menu', [OrderMenuController::class, 'index'])
        ->middleware('permission:pesan_menu_pelanggan,R,pelanggan,R|C|U|D|A')
        ->name('customer.menu');
    Route::post('/dashboard/pesan-menu', [OrderMenuController::class, 'store'])
        ->middleware('permission:pesan_menu_pelanggan,C,pelanggan')
        ->name('customer.menu.store');
    Route::get('/dashboard/pesan-ruangan', [OrderSpaceController::class, 'index'])
        ->middleware('permission:pesan_ruangan_pelanggan,R,pelanggan,R|C|U|D|A')
        ->name('customer.spaces');
    Route::get('/dashboard/pesan-ruangan/{id}', [OrderSpaceController::class, 'show'])
        ->middleware('permission:pesan_ruangan_pelanggan,R,pelanggan,R|C|U|D|A')
        ->name('customer.spaces.detail');
    Route::get('/dashboard/pesan-ruangan/{id}/availability', [OrderSpaceController::class, 'availability'])
        ->middleware('permission:pesan_ruangan_pelanggan,R,pelanggan,R|C|U|D|A')
        ->name('customer.spaces.availability');
    Route::post('/dashboard/pesan-ruangan/{id}', [OrderSpaceController::class, 'store'])
        ->middleware(['permission:pesan_ruangan_pelanggan,C,pelanggan', 'throttle:booking'])
        ->name('customer.spaces.store');
    Route::get('/dashboard/pesan-ruangan/{id}/add-on', [OrderSpaceController::class, 'addons'])
        ->middleware('permission:pesan_ruangan_pelanggan,R,pelanggan,R|C|U|D|A')
        ->name('customer.spaces.addon');
    Route::post('/dashboard/pesan-ruangan/hold/{transaksi}/cancel', [OrderSpaceController::class, 'cancelHold'])
        ->middleware('permission:riwayat_pesanan_pribadi,U,pelanggan')
        ->name('customer.spaces.cancel-hold');
    Route::get('/bookings/{transaksi}/pay', [BookingPaymentController::class, 'pay'])
        ->middleware('permission:riwayat_pesanan_pribadi,R,pelanggan')
        ->name('customer.bookings.pay');
    Route::post('/bookings/{transaksi}/apply-points', [BookingPaymentController::class, 'applyPoints'])
        ->middleware('permission:riwayat_pesanan_pribadi,U,pelanggan')
        ->name('customer.bookings.apply-points');
    Route::post('/bookings/{transaksi}/sync-status', [BookingPaymentController::class, 'syncStatus'])
        ->middleware('permission:riwayat_pesanan_pribadi,U,pelanggan')
        ->name('customer.bookings.sync-status');
    Route::post('/bookings/{transaksi}/simulate', [BookingPaymentController::class, 'simulate'])
        ->middleware('permission:riwayat_pesanan_pribadi,U,pelanggan')
        ->name('customer.bookings.simulate');
    Route::get('/dashboard/bookings/{transaksi}/receipt', [BookingPaymentController::class, 'receipt'])
        ->middleware('permission:riwayat_pesanan_pribadi,R,pelanggan')
        ->name('customer.bookings.receipt');
    Route::get('/dashboard/riwayat-pesanan', [OrderHistoryController::class, 'index'])
        ->middleware('permission:riwayat_pesanan_pribadi,R,pelanggan,R|C|U|D|A')
        ->name('customer.orders');
    Route::get('/dashboard/riwayat-point', [PointHistoryController::class, 'index'])
        ->middleware('permission:riwayat_poin_pribadi,R,pelanggan,R|C|U|D|A')
        ->name('customer.points');
});

// ================= ROUTE DASHBOARD ADMIN =================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active.account'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])
        ->middleware('permission:beranda_admin,R,admin,R|C|U|D|A')
        ->name('dashboard');

    Route::get('/ruangan', [AdminSpaceController::class, 'index'])->middleware('permission:manajemen_ruangan,R,admin,R|C|U|D|A')->name('spaces');
    Route::get('/ruangan/tambah', [AdminSpaceController::class, 'create'])->middleware('permission:manajemen_ruangan,C,admin')->name('spaces.create');
    Route::post('/ruangan', [AdminSpaceController::class, 'store'])->middleware('permission:manajemen_ruangan,C,admin')->name('spaces.store');
    Route::get('/ruangan/{ruangan}/edit', [AdminSpaceController::class, 'edit'])->middleware('permission:manajemen_ruangan,U,admin')->name('spaces.edit');
    Route::put('/ruangan/{ruangan}', [AdminSpaceController::class, 'update'])->middleware('permission:manajemen_ruangan,U,admin')->name('spaces.update');
    Route::patch('/ruangan/{ruangan}/nonaktifkan', [AdminSpaceController::class, 'deactivate'])->middleware('permission:manajemen_ruangan,U,admin')->name('spaces.deactivate');
    Route::patch('/ruangan/{ruangan}/aktifkan', [AdminSpaceController::class, 'activate'])->middleware('permission:manajemen_ruangan,U,admin')->name('spaces.activate');
    Route::delete('/ruangan/{ruangan}', [AdminSpaceController::class, 'destroy'])->middleware('permission:manajemen_ruangan,D,admin')->name('spaces.destroy');

    Route::get('/menu-paket', [AdminMenuController::class, 'index'])->middleware('permission:manajemen_menu_paket,R,admin,R|C|U|D|A')->name('menus');
    Route::get('/menu-paket/kategori', [AdminMenuController::class, 'index'])->middleware('permission:manajemen_menu_paket,R,admin,R|C|U|D|A')->name('categories.index');
    Route::post('/kategori-menu', [AdminMenuController::class, 'storeCategory'])->middleware('permission:manajemen_menu_paket,C,admin')->name('categories.store');
    Route::put('/menu-paket/kategori/{kategoriMenu}', [AdminMenuController::class, 'updateCategory'])->middleware('permission:manajemen_menu_paket,U,admin')->name('categories.update');
    Route::delete('/menu-paket/kategori/{kategoriMenu}', [AdminMenuController::class, 'destroyCategory'])->middleware('permission:manajemen_menu_paket,D,admin')->name('categories.destroy');
    Route::get('/menu-paket/tambah', [AdminMenuController::class, 'create'])->middleware('permission:manajemen_menu_paket,C,admin')->name('menus.create');
    Route::post('/menu-paket/menu', [AdminMenuController::class, 'storeMenu'])->middleware('permission:manajemen_menu_paket,C,admin')->name('menus.store');
    Route::get('/menu-paket/menu/{menu}/edit', [AdminMenuController::class, 'editMenu'])->middleware('permission:manajemen_menu_paket,U,admin')->name('menus.edit');
    Route::put('/menu-paket/menu/{menu}', [AdminMenuController::class, 'updateMenu'])->middleware('permission:manajemen_menu_paket,U,admin')->name('menus.update');
    Route::delete('/menu-paket/menu/{menu}', [AdminMenuController::class, 'destroyMenu'])->middleware('permission:manajemen_menu_paket,D,admin')->name('menus.destroy');
    Route::post('/menu-paket/paket', [AdminMenuController::class, 'storePackage'])->middleware('permission:manajemen_menu_paket,C,admin')->name('packages.store');
    Route::get('/menu-paket/paket/{paketMenu}/edit', [AdminMenuController::class, 'editPackage'])->middleware('permission:manajemen_menu_paket,U,admin')->name('packages.edit');
    Route::put('/menu-paket/paket/{paketMenu}', [AdminMenuController::class, 'updatePackage'])->middleware('permission:manajemen_menu_paket,U,admin')->name('packages.update');
    Route::delete('/menu-paket/paket/{paketMenu}', [AdminMenuController::class, 'destroyPackage'])->middleware('permission:manajemen_menu_paket,D,admin')->name('packages.destroy');

    Route::get('/fasilitas', [AdminFacilityController::class, 'index'])->middleware('permission:manajemen_ruangan,R,admin,R|C|U|D|A')->name('facilities');
    Route::get('/fasilitas/tambah', [AdminFacilityController::class, 'create'])->middleware('permission:manajemen_ruangan,C,admin')->name('facilities.create');
    Route::post('/fasilitas', [AdminFacilityController::class, 'store'])->middleware('permission:manajemen_ruangan,C,admin')->name('facilities.store');
    Route::get('/fasilitas/{fasilitas}/edit', [AdminFacilityController::class, 'edit'])->middleware('permission:manajemen_ruangan,U,admin')->name('facilities.edit');
    Route::put('/fasilitas/{fasilitas}', [AdminFacilityController::class, 'update'])->middleware('permission:manajemen_ruangan,U,admin')->name('facilities.update');
    Route::delete('/fasilitas/{fasilitas}', [AdminFacilityController::class, 'destroy'])->middleware('permission:manajemen_ruangan,D,admin')->name('facilities.destroy');

    Route::get('/pesanan', [AdminOrderController::class, 'index'])->middleware('permission:riwayat_transaksi,R,admin|finance|owner,R|C|U|D|A')->name('orders');
    Route::get('/pesanan/{transaksi}/struk', [AdminOrderController::class, 'receipt'])->middleware('permission:riwayat_transaksi,R,admin|finance|owner,R|C|U|D|A')->name('orders.receipt');
    Route::get('/qr-meja', [TableQrController::class, 'adminIndex'])->middleware('permission:qr_code_meja,R,admin,R|C|U|D|A')->name('table-qr');
    Route::get('/riwayat-pengajuan', [AdminSubmissionController::class, 'index'])
        ->middleware('permission:riwayat_pengajuan,R,admin,R|C|U|D|A')
        ->name('submissions');
});

// ================= ROUTE DASHBOARD FINANCE =================
Route::prefix('finance')->name('finance.')->middleware(['auth', 'active.account'])->group(function () {
    Route::get('/', [FinanceController::class, 'dashboard'])
        ->middleware('role:finance')
        ->name('dashboard');
    Route::get('/refund', [FinanceController::class, 'refunds'])->middleware('permission:daftar_refund,R,finance,R|C|U|D|A')->name('refunds');
    Route::patch('/refund/{refund}/approve', [FinanceController::class, 'approveRefund'])->middleware('permission:daftar_refund,A,finance')->name('refunds.approve');
    Route::patch('/refund/{refund}/reject', [FinanceController::class, 'rejectRefund'])->middleware('permission:daftar_refund,A,finance')->name('refunds.reject');
    Route::get('/transaksi', [FinanceController::class, 'transactions'])->middleware('permission:riwayat_transaksi,R,admin|finance|owner,R|C|U|D|A')->name('transactions');
    Route::get('/transaksi/export/pdf', [FinanceController::class, 'exportTransactionsPdf'])
        ->middleware(['permission:ekspor_riwayat_transaksi_pdf,R,finance,R|C|U|D|A', 'throttle:report-export'])
        ->name('transactions.export.pdf');
    Route::get('/transaksi/export/excel', [FinanceController::class, 'exportTransactionsExcel'])
        ->middleware(['permission:ekspor_riwayat_transaksi_excel,R,finance,R|C|U|D|A', 'throttle:report-export'])
        ->name('transactions.export.excel');
    Route::get('/laporan', [FinanceController::class, 'reports'])->middleware('permission:laporan_keuangan,R,finance,R|C|U|D|A')->name('reports');
    Route::get('/laporan/export/pdf', [FinanceController::class, 'exportReportsPdf'])
        ->middleware(['permission:ekspor_laporan_keuangan_pdf,R,finance,R|C|U|D|A', 'throttle:report-export'])
        ->name('reports.export.pdf');
    Route::get('/laporan/export/excel', [FinanceController::class, 'exportReportsExcel'])
        ->middleware(['permission:ekspor_laporan_keuangan_excel,R,finance,R|C|U|D|A', 'throttle:report-export'])
        ->name('reports.export.excel');
});

// ================= ROUTE DASHBOARD KASIR =================
Route::prefix('kasir')->name('kasir.')->middleware(['auth', 'active.account'])->group(function () {
    Route::get('/', [KasirDashboardController::class, 'index'])
        ->middleware('permission:beranda_kasir,R,kasir,R|C|U|D|A')
        ->name('dashboard');
    Route::get('/transaksi-menu', [KasirController::class, 'menu'])->middleware('permission:transaksi_menu_kasir,R,kasir,R|C|U|D|A')->name('menu');
    Route::post('/transaksi-menu/checkout/draft', [KasirController::class, 'saveMenuCheckoutDraft'])
        ->middleware(['permission:transaksi_menu_kasir,C,kasir', 'throttle:kasir-pos'])
        ->name('menu.checkout.draft');
    Route::get('/transaksi-menu/checkout', [KasirController::class, 'menuCheckout'])->middleware('permission:transaksi_menu_kasir,R,kasir,R|C|U|D|A')->name('menu.checkout');
    Route::post('/transaksi-menu/checkout', [KasirController::class, 'storeMenuOrder'])
        ->middleware(['permission:transaksi_menu_kasir,C,kasir', 'throttle:kasir-pos'])
        ->name('menu.store');

    Route::get('/transaksi-ruangan', [KasirController::class, 'rooms'])->middleware('permission:transaksi_ruangan_kasir,R,kasir,R|C|U|D|A')->name('rooms');
    Route::get('/transaksi-ruangan/{ruangan}/availability', [KasirController::class, 'roomAvailability'])
        ->middleware(['permission:transaksi_ruangan_kasir,R,kasir,R|C|U|D|A', 'throttle:kasir-search'])
        ->name('rooms.availability');
    Route::post('/transaksi-ruangan', [KasirController::class, 'storeRoomOrder'])
        ->middleware(['permission:transaksi_ruangan_kasir,C,kasir', 'throttle:kasir-pos'])
        ->name('rooms.store');

    Route::get('/pelanggan/search', [KasirController::class, 'searchMembers'])
        ->middleware(['permission:transaksi_menu_kasir|transaksi_ruangan_kasir,R,kasir,R|C|U|D|A', 'throttle:kasir-search'])
        ->name('members.search');
    Route::get('/struk/{transaksi}', [KasirController::class, 'receipt'])->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir|riwayat_transaksi_kasir|riwayat_transaksi,R,kasir,R|C|U|D|A')->name('receipt');
    Route::post('/struk/{transaksi}/konfirmasi-cetak', [KasirController::class, 'confirmReceiptPrint'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir|riwayat_transaksi_kasir|riwayat_transaksi,R,kasir,R|C|U|D|A')
        ->name('receipt.confirm-print');

    Route::get('/pembayaran/{transaksi}', [KasirController::class, 'pay'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir|riwayat_transaksi_kasir,R,kasir,R|C|U|D|A')
        ->name('pay');
    Route::post('/pembayaran/{transaksi}/sync', [KasirController::class, 'syncMidtransPayment'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir,C,kasir')
        ->name('pay.sync');
    Route::post('/pembayaran/{transaksi}/simulate', [KasirController::class, 'simulateMidtransPayment'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir,C,kasir')
        ->name('pay.simulate');
    Route::post('/pembayaran/{transaksi}/cancel', [KasirController::class, 'cancelMidtransPayment'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir,C,kasir')
        ->name('pay.cancel');

    // Device QR Display & QRIS Dinamis
    Route::get('/qr-display', [KasirController::class, 'qrDisplay'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir,R,kasir,R|C|U|D|A')
        ->name('qr-display');
    Route::get('/qr-display/active', [KasirController::class, 'qrDisplayActive'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir,R,kasir,R|C|U|D|A')
        ->name('qr-display.active');
    Route::post('/qr-display/reset-token', [KasirController::class, 'resetQrDisplayToken'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir,U,kasir')
        ->name('qr-display.reset-token');
    Route::get('/qris-dinamis/{transaksi}/status', [KasirController::class, 'dynamicQrisStatus'])
        ->middleware('permission:transaksi_menu_kasir|transaksi_ruangan_kasir|riwayat_transaksi_kasir,R,kasir,R|C|U|D|A')
        ->name('qris.status');
    Route::post('/qris-dinamis/{transaksi}/simulate', [KasirController::class, 'simulateDynamicQris'])
        ->middleware(['permission:transaksi_menu_kasir|transaksi_ruangan_kasir,C,kasir', 'throttle:kasir-pos'])
        ->name('qris.simulate');
    Route::post('/qris-dinamis/{transaksi}/cancel', [KasirController::class, 'cancelDynamicQris'])
        ->middleware(['permission:transaksi_menu_kasir|transaksi_ruangan_kasir,U,kasir', 'throttle:kasir-pos'])
        ->name('qris.cancel');

    Route::get('/riwayat-transaksi', [KasirController::class, 'transactions'])->middleware('permission:riwayat_transaksi_kasir,R,kasir,R|C|U|D|A')->name('transactions');

    Route::get('/perubahan-status', [KasirController::class, 'status'])->middleware('permission:perubahan_status_transaksi,R,kasir,R|C|U|D|A')->name('status');
    Route::patch('/perubahan-status/menu/{transaksi}', [KasirController::class, 'updateMenuStatus'])
        ->middleware(['permission:perubahan_status_transaksi,U,kasir', 'throttle:kasir-pos'])
        ->name('status.menu.update');
    Route::patch('/perubahan-status/ruangan/{transaksi}', [KasirController::class, 'updateRoomStatus'])
        ->middleware(['permission:perubahan_status_transaksi,U,kasir', 'throttle:kasir-pos'])
        ->name('status.room.update');
});

// ================= ROUTE DASHBOARD SUPER ADMIN =================
// ================= ROUTE DASHBOARD SUPER ADMIN =================
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'active.account'])->group(function () {
    Route::get('/', [SuperAdminController::class, 'dashboard'])
        ->middleware('role:superadmin')
        ->name('dashboard');
    Route::get('/akun', [SuperAdminController::class, 'accounts'])
        ->middleware('permission:manajemen_akun,R,superadmin,R|C|U|D|A')
        ->name('accounts');
    Route::get('/shift-kasir', [SuperAdminController::class, 'kasirShifts'])
        ->middleware('permission:manajemen_shift,R,superadmin,R|C|U|D|A')
        ->name('shifts.index');
    Route::post('/akun', [SuperAdminController::class, 'storeAccount'])
        ->middleware('permission:manajemen_akun,C,superadmin')
        ->name('accounts.store');
    Route::put('/akun/{pengguna}', [SuperAdminController::class, 'updateAccount'])
        ->middleware('permission:manajemen_akun,U,superadmin')
        ->name('accounts.update');
    Route::delete('/akun/{pengguna}', [SuperAdminController::class, 'destroyAccount'])
        ->middleware('permission:manajemen_akun,D,superadmin')
        ->name('accounts.destroy');
    Route::post('/shift-kasir', [SuperAdminController::class, 'storeKasirShift'])
        ->middleware('permission:manajemen_shift,C,superadmin')
        ->name('shifts.store');
    Route::put('/shift-kasir/{shiftKasir}', [SuperAdminController::class, 'updateKasirShift'])
        ->middleware('permission:manajemen_shift,U,superadmin')
        ->name('shifts.update');
    Route::delete('/shift-kasir/{shiftKasir}', [SuperAdminController::class, 'destroyKasirShift'])
        ->middleware('permission:manajemen_shift,D,superadmin')
        ->name('shifts.destroy');
    Route::get('/hak-akses', [SuperAdminController::class, 'permissions'])
        ->middleware('permission:manajemen_hak_akses,R,superadmin,R|C|U|D|A')
        ->name('permissions');
    Route::put('/hak-akses', [SuperAdminController::class, 'updatePermissions'])
        ->middleware('permission:manajemen_hak_akses,U,superadmin')
        ->name('permissions.update');
    Route::post('/hak-akses/reset', [SuperAdminController::class, 'resetPermissions'])
        ->middleware('permission:manajemen_hak_akses,U,superadmin')
        ->name('permissions.reset');
    Route::get('/poin-pajak', [SuperAdminController::class, 'settings'])
        ->middleware('role:superadmin')
        ->name('settings');
    Route::put('/poin-pajak', [SuperAdminController::class, 'updateSettings'])
        ->middleware('role:superadmin')
        ->name('settings.update');
    Route::post('/poin-pajak/reset', [SuperAdminController::class, 'resetSettings'])
        ->middleware('role:superadmin')
        ->name('settings.reset');
});

// ================= ROUTE DASHBOARD OWNER =================
Route::prefix('owner')->name('owner.')->middleware(['auth', 'active.account'])->group(function () {
    Route::get('/', [OwnerController::class, 'dashboard'])
        ->middleware('permission:beranda_owner,R,owner,R|C|U|D|A')
        ->name('dashboard');
    Route::get('/persetujuan', [OwnerApprovalController::class, 'index'])
        ->middleware('permission:persetujuan_perubahan,R|A,owner,R|C|U|D|A')
        ->name('approvals');
    Route::patch('/persetujuan/{permintaanPersetujuan}/approve', [OwnerApprovalController::class, 'approve'])
        ->middleware('permission:persetujuan_perubahan,R|A,owner,A')
        ->name('approvals.approve');
    Route::patch('/persetujuan/{permintaanPersetujuan}/reject', [OwnerApprovalController::class, 'reject'])
        ->middleware('permission:persetujuan_perubahan,R|A,owner,A')
        ->name('approvals.reject');
    Route::get('/audit-log', [OwnerController::class, 'audit'])
        ->middleware('permission:audit_log,R,owner,R|C|U|D|A')
        ->name('audit');
    Route::get('/laporan-operasional', [OwnerOperationalReportController::class, 'index'])
        ->middleware('permission:laporan_operasional,R,owner,R|C|U|D|A')
        ->name('operational');
    Route::get('/laporan-operasional/export/pdf', [OwnerOperationalReportController::class, 'exportPdf'])
        ->middleware(['permission:ekspor_laporan_operasional_pdf,R,owner,R|C|U|D|A', 'throttle:report-export'])
        ->name('operational.export.pdf');
    Route::get('/laporan-operasional/export/excel', [OwnerOperationalReportController::class, 'exportExcel'])
        ->middleware(['permission:ekspor_laporan_operasional_excel,R,owner,R|C|U|D|A', 'throttle:report-export'])
        ->name('operational.export.excel');
    Route::get('/laporan-produktivitas', [OwnerProductivityReportController::class, 'index'])
        ->middleware('permission:laporan_produktivitas,R,owner,R|C|U|D|A')
        ->name('productivity');
    Route::get('/laporan-produktivitas/export/pdf', [OwnerProductivityReportController::class, 'exportPdf'])
        ->middleware(['permission:ekspor_laporan_produktivitas_pdf,R,owner,R|C|U|D|A', 'throttle:report-export'])
        ->name('productivity.export.pdf');
    Route::get('/laporan-produktivitas/export/excel', [OwnerProductivityReportController::class, 'exportExcel'])
        ->middleware(['permission:ekspor_laporan_produktivitas_excel,R,owner,R|C|U|D|A', 'throttle:report-export'])
        ->name('productivity.export.excel');
    Route::get('/laporan-keuangan', [OwnerFinancialReportController::class, 'index'])
        ->middleware('permission:laporan_keuangan,R,owner,R|C|U|D|A')
        ->name('financial');
    Route::get('/laporan-keuangan/export/pdf', [OwnerFinancialReportController::class, 'exportPdf'])
        ->middleware(['permission:ekspor_laporan_keuangan_pdf,R,owner,R|C|U|D|A', 'throttle:report-export'])
        ->name('financial.export.pdf');
    Route::get('/laporan-keuangan/export/excel', [OwnerFinancialReportController::class, 'exportExcel'])
        ->middleware(['permission:ekspor_laporan_keuangan_excel,R,owner,R|C|U|D|A', 'throttle:report-export'])
        ->name('financial.export.excel');
});
