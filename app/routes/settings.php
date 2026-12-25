<?php

use App\Http\Controllers\Settings\LocaleController;
use App\Http\Controllers\Settings\LocationController;
use App\Http\Controllers\Settings\MobileTokenController;
use App\Http\Controllers\Settings\OrganizationController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::post('settings/locale', LocaleController::class)->name('locale.update');
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Revocation remains available even after an email change makes the account unverified.
    Route::get('settings/mobile-tokens', [MobileTokenController::class, 'index'])->name('mobile-tokens.index');
    Route::delete('settings/mobile-tokens/{token}', [MobileTokenController::class, 'destroy'])->whereNumber('token')->name('mobile-tokens.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('settings/organization', OrganizationController::class)->name('organization.select');
    Route::post('settings/location', LocationController::class)->name('location.select');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
