<?php

use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\SocialiteController;
use Illuminate\Support\Facades\Route;

// Google OAuth (Laravel Socialite)
Route::middleware('guest')->group(function () {
    Route::get('auth/google/redirect', [SocialiteController::class, 'redirectToGoogle'])
        ->name('auth.google.redirect');

    Route::get('auth/google/callback', [SocialiteController::class, 'handleGoogleCallback'])
        ->name('auth.google.callback');
});

// Compatibility endpoints for existing Breeze URL paths alongside Laravel Fortify routes
Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.legacy_notice');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.legacy_confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->name('password.legacy_confirm.store');

    Route::put('password', [PasswordController::class, 'update'])
        ->name('password.legacy_update');
});
