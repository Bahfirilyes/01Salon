<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\Dashboard\BookingController as DashboardBookingController;
use App\Http\Controllers\Dashboard\PushController as DashboardPushController;
use App\Http\Controllers\Dashboard\QueueController;
use App\Http\Controllers\Dashboard\ServiceController;
use App\Http\Controllers\Dashboard\SettingsController;
use App\Http\Controllers\Dashboard\StaffController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\SalonController;
use App\Http\Controllers\Public\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));
Route::post('/langue/{locale}', LocaleController::class)->name('locale');

// pages client (QR code du salon)
Route::prefix('s/{salon:slug}')->middleware('client.locale')->group(function () {
    Route::get('/', [SalonController::class, 'show'])->name('salon.show');

    Route::post('/tour', [TicketController::class, 'store'])->middleware('throttle:6,1')->name('ticket.store');
    Route::get('/tour/{token}', [TicketController::class, 'show'])->name('ticket.show');
    Route::get('/tour/{token}/etat', [TicketController::class, 'status'])->middleware('throttle:60,1')->name('ticket.status');
    Route::post('/tour/{token}/annuler', [TicketController::class, 'cancel'])->name('ticket.cancel');
    Route::post('/tour/{token}/push', [TicketController::class, 'subscribe'])->middleware('throttle:10,1')->name('ticket.push');

    Route::get('/reserver', [BookingController::class, 'create'])->name('booking.create');
    Route::get('/reserver/creneaux', [BookingController::class, 'slots'])->middleware('throttle:60,1')->name('booking.slots');
    Route::post('/reserver', [BookingController::class, 'store'])->middleware('throttle:6,1')->name('booking.store');
    Route::get('/rdv/{token}', [BookingController::class, 'show'])->name('booking.show');
    Route::post('/rdv/{token}/annuler', [BookingController::class, 'cancel'])->name('booking.cancel');
    Route::post('/rdv/{token}/push', [BookingController::class, 'subscribe'])->middleware('throttle:10,1')->name('booking.push');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');
Route::get('/sso/{user}', [SsoController::class, 'login'])->middleware('signed')->name('sso');
Route::post('/sso/quitter', [SsoController::class, 'leave'])->middleware('auth')->name('sso.leave');

Route::get('/app.webmanifest', [SettingsController::class, 'manifest'])->name('app.manifest');

// espace salon
Route::middleware(['auth', 'salon'])->prefix('dashboard')->group(function () {
    Route::get('/', [QueueController::class, 'index'])->name('dashboard');
    Route::post('/file/ouverture', [QueueController::class, 'toggle'])->name('queue.toggle');
    Route::post('/file', [QueueController::class, 'store'])->name('queue.store');
    Route::post('/file/suivant', [QueueController::class, 'next'])->name('queue.next');
    Route::post('/file/{ticket}/{action}', [QueueController::class, 'update'])->whereIn('action', ['call', 'done', 'no_show', 'cancel', 'back'])->name('queue.update');

    Route::get('/rendez-vous', [DashboardBookingController::class, 'index'])->name('bookings.index');
    Route::get('/rendez-vous/creneaux', [DashboardBookingController::class, 'slots'])->name('bookings.slots');
    Route::post('/rendez-vous', [DashboardBookingController::class, 'store'])->name('bookings.store');
    Route::post('/rendez-vous/{booking}/{action}', [DashboardBookingController::class, 'update'])->whereIn('action', ['done', 'no_show', 'cancel'])->name('bookings.update');

    Route::get('/prestations', [ServiceController::class, 'index'])->name('services.index');
    Route::post('/prestations', [ServiceController::class, 'store'])->name('services.store');
    Route::put('/prestations/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/prestations/{service}', [ServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/equipe', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/equipe', [StaffController::class, 'store'])->name('staff.store');
    Route::put('/equipe/{staff}', [StaffController::class, 'update'])->name('staff.update');
    Route::delete('/equipe/{staff}', [StaffController::class, 'destroy'])->name('staff.destroy');

    Route::get('/parametres', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/parametres', [SettingsController::class, 'update'])->name('settings.update');
    Route::put('/parametres/horaires', [SettingsController::class, 'hours'])->name('settings.hours');
    Route::put('/parametres/mot-de-passe', [SettingsController::class, 'password'])->name('settings.password');
    Route::post('/parametres/fidelite', [SettingsController::class, 'link'])->name('settings.fidelite.link');
    Route::delete('/parametres/fidelite', [SettingsController::class, 'unlink'])->name('settings.fidelite.unlink');
    Route::get('/affiche', [SettingsController::class, 'poster'])->name('settings.poster');

    Route::post('/push', [DashboardPushController::class, 'store'])->middleware('throttle:10,1')->name('dashboard.push');
});
