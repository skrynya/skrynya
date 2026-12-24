<?php

use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::get('me', [ProfileController::class, 'show'])->name('profile.show');
Route::patch('me', [ProfileController::class, 'update'])->name('profile.update');
Route::put('me/locale', [ProfileController::class, 'locale'])->name('profile.locale');
Route::put('me/password', [ProfileController::class, 'password'])->middleware(['verified', 'throttle:6,1'])->name('profile.password');
Route::get('me/tokens', [TokenController::class, 'index'])->name('tokens.index');
Route::delete('me/tokens/current', [TokenController::class, 'destroyCurrent'])->name('tokens.current');
Route::delete('me/tokens/{token}', [TokenController::class, 'destroy'])->whereNumber('token')->name('tokens.destroy');
