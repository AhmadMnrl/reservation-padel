<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\TransactionController;
use App\Models\Lapangan;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('nonadmin')->group(function (): void {
Route::get('/', fn () => Inertia::render('Home', [
    'courts' => Lapangan::query()->where('status', 'aktif')->orderBy('id')->limit(3)->get(),
]))->name('home');
Route::get('/courts', [CourtController::class, 'index'])->name('courts.index');
Route::get('/courts/{lapangan}', [CourtController::class, 'show'])->name('courts.show');
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/midtrans/notification', PaymentWebhookController::class)->name('midtrans.notification');

Route::middleware([
    'auth',
    'player',
    'cache.headers:no_store;private',
    \Inertia\EncryptHistoryMiddleware::class,
])->group(function (): void {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware([
    'auth',
    'player',
    'verified',
    'cache.headers:no_store;private',
    \Inertia\EncryptHistoryMiddleware::class,
])->group(function (): void {
    Route::get('/dashboard', [TransactionController::class, 'dashboard'])->name('dashboard');
    Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::get('/availability', [BookingController::class, 'availability'])->name('availability');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{reservasi}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transactions/{reservasi}/pay', [TransactionController::class, 'pay'])->name('transactions.pay');
    Route::get('/transactions/{reservasi}/status', [TransactionController::class, 'status'])->name('transactions.status');
    Route::post('/transactions/{reservasi}/sync-status', [TransactionController::class, 'syncStatus'])->name('transactions.sync-status');
    Route::post('/reservations/{reservasi}/cancel', [BookingController::class, 'cancel'])->name('reservations.cancel');
});

Route::prefix('admin')->middleware([
    'auth',
    'admin',
    'cache.headers:no_store;private',
    \Inertia\EncryptHistoryMiddleware::class,
])->group(function (): void {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/courts', [AdminController::class, 'courts'])->name('admin.courts');
    Route::post('/courts', [AdminController::class, 'storeCourt'])->name('admin.courts.store');
    Route::put('/courts/{lapangan}', [AdminController::class, 'updateCourt'])->name('admin.courts.update');
    Route::delete('/courts/{lapangan}', [AdminController::class, 'destroyCourt'])->name('admin.courts.destroy');
    Route::post('/reservations/{reservasi}/approve', [AdminController::class, 'approveReservation'])->name('admin.reservations.approve');
    Route::get('/reservations', [AdminController::class, 'reservations'])->name('admin.reservations');
    Route::get('/schedules', [AdminController::class, 'schedules'])->name('admin.schedules');
    Route::post('/schedules', [AdminController::class, 'closeSchedule'])->name('admin.schedules.close');
    Route::delete('/schedules/{jadwalTutup}', [AdminController::class, 'openSchedule'])->name('admin.schedules.open');
    Route::get('/reports', [AdminController::class, 'reports'])->name('admin.reports');
});
