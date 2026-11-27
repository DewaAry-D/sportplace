<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\Mitra\DashboardController as MitraDashboardController;
use App\Http\Controllers\Mitra\FieldController;
use App\Http\Controllers\Mitra\NotificationController;
use App\Http\Controllers\Mitra\OnboardingController;
use App\Http\Controllers\Mitra\OrderController;
use App\Http\Controllers\Mitra\PricingController;
use App\Http\Controllers\Mitra\ProfileController as MitraProfileController;
use App\Http\Controllers\Mitra\ReportController as MitraReportController;
use App\Http\Controllers\Mitra\ScheduleController;
use App\Http\Controllers\Mitra\VenueController;
use App\Http\Controllers\Mitra\WithdrawalController;
use App\Http\Controllers\Penyewa\BookingHistoryController;
use App\Http\Controllers\Penyewa\CalendarController;
use App\Http\Controllers\Penyewa\CourtListingController;
use App\Http\Controllers\Penyewa\PaymentController;
use App\Http\Controllers\Penyewa\ProfileController as PenyewaProfileController;
use App\Http\Controllers\WelcomeController;

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ListingModerationController;
use App\Http\Controllers\Admin\MitraVerificationController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Models\MitraProfile;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::redirect('/beranda', '/')->name('beranda');
Route::get('/tentang-kami', function () {
    return view('user-public.tentang-kami');
})->name('tentang-kami');
Route::redirect('/about', '/tentang-kami');
Route::get('/bantuan', [HelpController::class, 'index'])->name('bantuan');
Route::redirect('/faq', '/bantuan');

// FR-AUTH-001..005 (PUB-04/05/06). Dipakai bersama 3 peran — lihat CLAUDE.md §1.
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store');

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    // FR-AUTH-002 (T1.2). Rate limit percobaan verifikasi & kirim ulang (NFR-REC-001).
    Route::get('/otp/verify', [OtpVerificationController::class, 'show'])->name('otp.verify.show');
    Route::post('/otp/verify', [OtpVerificationController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('otp.verify');
    Route::post('/otp/resend', [OtpVerificationController::class, 'resend'])
        ->middleware('throttle:5,1')
        ->name('otp.resend');

    // FR-AUTH-004 (T1.4). Lupa & reset password.
    Route::get('/forgot-password', [PasswordResetController::class, 'forgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.send-reset-link');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'updatePassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    // Mendukung POST (standar form) dan GET (untuk kemudahan navigasi URL browser)
    Route::match(['get', 'post'], '/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

// Area Publik Penyewa — Eksplorasi katalog, detail lapangan, dan cek kalender real-time tanpa login (PRD §8.1 / PUB-01..03, FR-CAT-002..003, FR-BOOK-001)
Route::prefix('penyewa')->name('penyewa.')->group(function () {
    Route::get('/lapangan', [CourtListingController::class, 'index'])->name('lapangan');
    Route::get('/lapangan/{id}', [CourtListingController::class, 'show'])->name('lapangan.detail');
    Route::post('/lapangan/{id}/review', [CourtListingController::class, 'storeReview'])->name('lapangan.review');
    Route::get('/booking/baru', [CourtListingController::class, 'index'])->name('booking.baru');
    Route::get('/kalender/{id?}', [CalendarController::class, 'index'])->name('kalender');
});

// Shortcut URL publik
Route::redirect('/lapangan', '/penyewa/lapangan');

// Verifikasi Tiket QR Code (Publik, dapat discan langsung dari kamera smartphone atau petugas arena)
Route::get('/tiket/{code}', [PaymentController::class, 'verifyTicket'])->name('booking.verify');
Route::post('/tiket/{code}/checkin', [PaymentController::class, 'checkInTicket'])->name('booking.checkin');

// Webhook HTTP Notification Midtrans Gateway (Publik, tanpa CSRF / Auth)
Route::post('/api/midtrans/notification', [PaymentController::class, 'handleNotification'])->name('midtrans.notification');
Route::post('/midtrans/notification', [PaymentController::class, 'handleNotification'])->name('midtrans.notification.alt');

// Area Terproteksi Penyewa — Wajib login untuk booking, checkout, pembayaran, riwayat, dan profil (PRD FR-BOOK-002, FR-PAY-001)
Route::middleware(['auth'])->prefix('penyewa')->name('penyewa.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Penyewa\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pembayaran/{id?}', [PaymentController::class, 'review'])->name('pembayaran');
    Route::get('/review-pembayaran/{id?}', [PaymentController::class, 'review'])->name('pembayaran.review');
    Route::get('/checkout/{id?}', [PaymentController::class, 'review'])->name('checkout');
    Route::post('/bayar/{id?}', [PaymentController::class, 'processPayment'])->name('pembayaran.process');
    Route::get('/booking/{id?}', [PaymentController::class, 'show'])->name('booking.detail');
    Route::get('/booking/{id}/check-status', [PaymentController::class, 'checkPaymentStatus'])->name('booking.check-status');
    Route::post('/booking/{id}/confirm-payment', [PaymentController::class, 'confirmPayment'])->name('booking.confirm-payment');
    Route::get('/tiket/{id?}', [PaymentController::class, 'show'])->name('booking.ticket');
    Route::post('/booking/{id}/cancel', [PaymentController::class, 'cancel'])->name('booking.cancel');
    Route::get('/booking/{id}/invoice', [PaymentController::class, 'invoice'])->name('booking.invoice');
    Route::get('/riwayat', [BookingHistoryController::class, 'index'])->name('riwayat');
    Route::get('/profil', [PenyewaProfileController::class, 'index'])->name('profil');
    Route::put('/profil', [PenyewaProfileController::class, 'update'])->name('profil.update');
});

// Area Mitra — Gerbang akses: MTR-01, MTR-02 terbuka untuk semua status mitra.
// MTR-03 ke atas wajib mitra.approved (EC-17, BR-002, PRD §12.2/§12.6).
Route::middleware(['auth', 'role:mitra'])->prefix('mitra')->name('mitra.')->group(function () {
    // MTR-01: Pendaftaran Mitra
    Route::get('/pendaftaran', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('/pendaftaran', [OnboardingController::class, 'store'])->name('onboarding.store');

    // MTR-02: Status Verifikasi Akun
    Route::get('/status', [OnboardingController::class, 'showStatus'])->name('status');

    // MTR-12: Edit & Ajukan Ulang jika ditolak
    Route::get('/resubmit', [OnboardingController::class, 'editResubmit'])->name('resubmit');
    Route::post('/resubmit', [OnboardingController::class, 'resubmit'])->name('resubmit.store');

    // Akses Dokumen Privat Terproteksi
    Route::get('/dokumen/{type}', [OnboardingController::class, 'downloadDocument'])->name('document.download');

    // T10.1: Notifikasi Mitra (FR-NOTIF-001, BR-027)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('/notifikasi/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');

    Route::middleware('mitra.approved')->group(function () {
        Route::get('/dashboard', [MitraDashboardController::class, 'index'])->name('dashboard');

        // MTR-04 & MTR-05b: Manajemen Venue (FR-VENUE-001..004)
        Route::get('/venues', [VenueController::class, 'index'])->name('venues.index');
        Route::get('/venues/create', [VenueController::class, 'create'])->name('venues.create');
        Route::post('/venues', [VenueController::class, 'store'])->name('venues.store');
        Route::get('/venues/{venue}/edit', [VenueController::class, 'edit'])->name('venues.edit');
        Route::put('/venues/{venue}', [VenueController::class, 'update'])->name('venues.update');
        Route::delete('/venues/{venue}', [VenueController::class, 'destroy'])->name('venues.destroy');
        Route::post('/venues/{venue}/submit', [VenueController::class, 'submitForReview'])->name('venues.submit');
        Route::post('/venues/{venue}/deactivate', [VenueController::class, 'deactivate'])->name('venues.deactivate');
        Route::post('/venues/{venue}/activate', [VenueController::class, 'activate'])->name('venues.activate');

        // MTR-04 & MTR-05: Manajemen Lapangan (FR-FIELD-001..004)
        Route::get('/venues/{venue}/fields', [FieldController::class, 'index'])->name('venues.fields.index');
        Route::get('/venues/{venue}/fields/create', [FieldController::class, 'create'])->name('venues.fields.create');
        Route::post('/venues/{venue}/fields', [FieldController::class, 'store'])->name('venues.fields.store');
        Route::get('/fields', [FieldController::class, 'allFields'])->name('fields.all');
        Route::get('/fields/{field}/edit', [FieldController::class, 'edit'])->name('fields.edit');
        Route::put('/fields/{field}', [FieldController::class, 'update'])->name('fields.update');
        Route::delete('/fields/{field}', [FieldController::class, 'destroy'])->name('fields.destroy');
        Route::post('/fields/{field}/submit', [FieldController::class, 'submitForReview'])->name('fields.submit');
        Route::post('/fields/{field}/toggle-status', [FieldController::class, 'toggleStatus'])->name('fields.toggle-status');
        Route::delete('/fields/{field}/photos/{photo}', [FieldController::class, 'deletePhoto'])->name('fields.photos.destroy');
        Route::post('/fields/{field}/photos/{photo}/set-primary', [FieldController::class, 'setPrimaryPhoto'])->name('fields.photos.set-primary');

        // MTR-06: Jadwal Operasional & Blokir Lapangan (FR-SCHED-001..002)
        Route::get('/jadwal', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::put('/fields/{field}/schedule', [ScheduleController::class, 'update'])->name('fields.schedule.update');
        Route::post('/fields/{field}/blocks', [ScheduleController::class, 'storeBlock'])->name('fields.blocks.store');
        Route::delete('/fields/{field}/blocks/{block}', [ScheduleController::class, 'destroyBlock'])->name('fields.blocks.destroy');
        Route::get('/fields/{field}/slots-json', [ScheduleController::class, 'slotsJson'])->name('fields.slots.json');

        // MTR-07: Pengaturan Harga Peak / Off-Peak (FR-FIELD-006)
        Route::get('/harga', [PricingController::class, 'index'])->name('pricing.index');
        Route::put('/fields/{field}/pricing', [PricingController::class, 'update'])->name('fields.pricing.update');

        // MTR-08, MTR-09, MTR-10: Pesanan Mitra (FR-ORDER-001..003)
        Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/pesanan/{order}/confirm-attendance', [OrderController::class, 'confirmAttendance'])->name('orders.confirm-attendance');
        Route::post('/pesanan/{order}/no-show', [OrderController::class, 'markNoShow'])->name('orders.no-show');
        Route::post('/pesanan/{order}/complete', [OrderController::class, 'complete'])->name('orders.complete');
        Route::post('/pesanan-bulk-complete', [OrderController::class, 'bulkComplete'])->name('orders.bulk-complete');

        // MTR-11: Laporan Pendapatan Mitra (FR-REPORT-002)
        Route::get('/laporan', [MitraReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/export', [MitraReportController::class, 'exportCsv'])->name('reports.export');

        // MTR-13 / FR-FIN-003: Penarikan Dana Mitra (Wallet & Withdrawal)
        Route::get('/penarikan', [WithdrawalController::class, 'index'])->name('withdrawals.index');

        // Profil & Legalitas Mitra
        Route::get('/profil', [MitraProfileController::class, 'index'])->name('profile.index');
    });
});

// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');

    Route::prefix('verifikasi')->name('verifikasi.')
        ->where(['mitra' => '[0-9]+'])
        ->group(function () {
            Route::get('/', [MitraVerificationController::class, 'index'])->name('index');
            Route::get('/{mitra}', [MitraVerificationController::class, 'show'])->name('show');
            Route::post('/{mitra}/setujui', [MitraVerificationController::class, 'approve'])->name('approve');
            Route::post('/{mitra}/tolak', [MitraVerificationController::class, 'reject'])->name('reject');
            Route::post('/{mitra}/data/{field}', [MitraVerificationController::class, 'reveal'])
                ->whereIn('field', array_keys(MitraProfile::SENSITIVE))
                ->middleware('throttle:30,1')->name('reveal');
            Route::get('/{mitra}/dokumen/{type}', [MitraVerificationController::class, 'document'])
                ->whereIn('type', array_keys(MitraProfile::DOCUMENTS))->name('document');
        });

    Route::prefix('moderasi')->name('moderasi.')
        ->middleware('can:moderate-listings')
        ->where(['jenis' => 'venue|lapangan', 'id' => '[0-9]+'])
        ->group(function () {
            Route::get('/', [ListingModerationController::class, 'index'])->name('index');
            Route::get('/{jenis}/{id}', [ListingModerationController::class, 'show'])->name('show');
            Route::post('/{jenis}/{id}/setujui', [ListingModerationController::class, 'approve'])->name('approve');
            Route::post('/{jenis}/{id}/tolak', [ListingModerationController::class, 'reject'])->name('reject');
        });

    Route::view('/master-data', 'admin.master.index')
        ->middleware('can:manage-master-data')->name('master.index');

    Route::prefix('transaksi')->name('transaksi.')->middleware('can:view-transactions')->group(function () {
        Route::get('/', [TransactionController::class, 'index'])->name('index');
        Route::get('/{id}', [TransactionController::class, 'show'])->whereNumber('id')->name('show');
    });

    Route::prefix('laporan')->name('laporan.')->middleware('can:view-reports')->group(function () {
        Route::get('/', [AdminReportController::class, 'index'])->name('index');
        // POST: mengekspor mencatat audit dan mengirim data pribadi, jadi harus lewat CSRF, bukan tautan biasa.
        Route::post('/unduh', [AdminReportController::class, 'download'])->middleware('throttle:10,1')->name('download');
    });

    Route::prefix('komisi')->name('komisi.')->middleware('can:manage-commission')->group(function () {
        Route::get('/', [CommissionController::class, 'index'])->name('index');
        Route::post('/tarif', [CommissionController::class, 'store'])->middleware('throttle:20,1')->name('store');
    });

    Route::prefix('pengguna')->name('pengguna.')->middleware('can:manage-users')->where(['id' => '[0-9]+'])->group(function () {
        Route::get('/', [UserManagementController::class, 'index'])->name('index');
        Route::get('/{id}', [UserManagementController::class, 'show'])->name('show');
        Route::post('/{id}/status', [UserManagementController::class, 'updateStatus'])->middleware('throttle:20,1')->name('status');
    });

    Route::get('/profil', [AdminProfileController::class, 'show'])->name('profile');
    Route::put('/profil', [AdminProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
    Route::put('/profil/password', [AdminProfileController::class, 'updatePassword'])->middleware('throttle:5,1')->name('profile.password');
    Route::post('/profil/sesi/keluar', [AdminProfileController::class, 'logoutOthers'])->middleware('throttle:5,1')->name('profile.sessions.logout');
});
