<?php

use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\BandController;
use App\Http\Controllers\Admin\CheckinController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\PaymentVerificationController;
use App\Http\Controllers\Admin\TicketTypeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentProofController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');

// Notifikasi server Midtrans (tanpa login, diverifikasi lewat signature)
Route::post('/midtrans/notification', [MidtransController::class, 'notification'])->name('midtrans.notification');

// User (auth)
Route::middleware('auth')->group(function () {
    Route::get('/midtrans/finish', [MidtransController::class, 'finish'])->name('midtrans.finish')->middleware('throttle:30,1');
    Route::get('/dashboard', function () {
        return redirect()->route('orders.index');
    })->name('dashboard');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create/{ticketType}', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order:booking_code}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order:booking_code}/payment', [PaymentProofController::class, 'store'])->name('orders.payment');
    Route::post('/orders/{order:booking_code}/midtrans', [MidtransController::class, 'pay'])->name('orders.midtrans')->middleware('throttle:30,1');
    Route::post('/orders/{order:booking_code}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
    Route::get('/files/student-card/{order:booking_code}', [FileController::class, 'studentCard'])->name('files.student-card');
    Route::get('/files/payment/{payment}', [FileController::class, 'payment'])->name('files.payment');
    Route::get('/orders/{order:booking_code}/tickets', [TicketController::class, 'showOrderTickets'])->name('orders.tickets');
    Route::get('/orders/{order:booking_code}/tickets/pdf', [TicketController::class, 'downloadOrderTicketsPdf'])->name('orders.tickets.pdf');
    Route::get('/orders/{order:booking_code}/tickets/download', [TicketController::class, 'downloadOrderTicketsPdf'])->name('orders.tickets.download');
    Route::get('/orders/{order:booking_code}/tickets/{ticket:ticket_code}/pdf', [TicketController::class, 'downloadSingleTicketPdf'])->name('orders.tickets.single.pdf');
});

// Admin & Staff Panel (auth + role.admin + admin.event)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role.admin', 'admin.event'])->group(function () {
    // Shared: Dapat diakses oleh Admin dan Staff
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/events/{event}/switch', [App\Http\Controllers\Admin\EventController::class, 'switch'])->name('events.switch');

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/export', [AdminOrderController::class, 'export'])->name('orders.export');

    Route::get('/checkin', [CheckinController::class, 'index'])->name('checkin.index');
    Route::post('/checkin', [CheckinController::class, 'verify'])->middleware('throttle:60,1');
    Route::post('/checkin/verify', [CheckinController::class, 'verify'])->name('checkin.verify')->middleware('throttle:60,1');

    // Admin Only: Khusus Administrator (Akses Ditolak 403 untuk Staff)
    Route::middleware('can:is-admin')->group(function () {
        Route::get('/event', fn () => redirect()->route('admin.events.index'))->name('event.index');
        Route::delete('/events/{event}/videos', [App\Http\Controllers\Admin\EventController::class, 'destroyVideo'])->name('events.videos.destroy');
        Route::post('/events/{event}/duplicate', [App\Http\Controllers\Admin\EventController::class, 'duplicate'])->name('events.duplicate');
        Route::post('/events/{event}/status', [App\Http\Controllers\Admin\EventController::class, 'updateStatus'])->name('events.status');
        Route::patch('/events/{event}/status', [App\Http\Controllers\Admin\EventController::class, 'updateStatus'])->name('events.update-status');
        Route::resource('events', App\Http\Controllers\Admin\EventController::class);

        Route::resource('bands', BandController::class);
        Route::resource('ticket-types', TicketTypeController::class);

        Route::get('/payments', [PaymentVerificationController::class, 'index'])->name('payments.index');
        Route::get('/payments/{payment}', [PaymentVerificationController::class, 'show'])->name('payments.show');
        Route::post('/payments/{payment}/approve', [PaymentVerificationController::class, 'approve'])->name('payments.approve');
        Route::post('/payments/{payment}/reject', [PaymentVerificationController::class, 'reject'])->name('payments.reject');

        Route::get('/payment-settings', [PaymentSettingController::class, 'edit'])->name('payment-settings.edit');
        Route::put('/payment-settings', [PaymentSettingController::class, 'update'])->name('payment-settings.update');

        Route::resource('users', UserController::class);

        Route::resource('users', UserController::class);
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
