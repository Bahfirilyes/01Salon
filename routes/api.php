<?php

use App\Http\Controllers\AdminApi\AccountController;
use App\Http\Controllers\AdminApi\SettingsController;
use App\Http\Middleware\AdminApiToken;
use Illuminate\Support\Facades\Route;

// API d'administration, appelée par l'admin central 01Consulting (même contrat que les autres produits)
Route::middleware(AdminApiToken::class)->prefix('admin')->group(function () {
    Route::get('/meta', [AccountController::class, 'meta']);
    Route::get('/accounts', [AccountController::class, 'index']);
    Route::post('/accounts', [AccountController::class, 'store']);
    Route::get('/accounts/{salon}', [AccountController::class, 'show']);
    Route::put('/accounts/{salon}', [AccountController::class, 'update']);
    Route::post('/accounts/{salon}/extend', [AccountController::class, 'extend']);
    Route::post('/accounts/{salon}/offer', [AccountController::class, 'applyOffer']);
    Route::post('/accounts/{salon}/password', [AccountController::class, 'resetPassword']);
    Route::post('/accounts/{salon}/impersonate', [AccountController::class, 'impersonate']);
    Route::delete('/accounts/{salon}', [AccountController::class, 'destroy']);
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::put('/settings', [SettingsController::class, 'update']);
    Route::post('/settings/test-mail', [SettingsController::class, 'testMail']);
    Route::post('/reminders', [SettingsController::class, 'runReminders']);
});
