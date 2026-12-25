<?php

use App\Http\Controllers\Api\V1\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('locales', LocaleController::class)->name('locales.index');
