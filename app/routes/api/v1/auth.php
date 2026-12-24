<?php

use App\Http\Controllers\Api\V1\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('auth/token', [TokenController::class, 'store'])->middleware('throttle:api-login')->name('auth.token');
