<?php

use App\Http\Controllers\Api\V1\SerialNumberController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/serial-numbers')->whereNumber('organization')->name('serial-numbers.')->group(function (): void {
    Route::get('/', [SerialNumberController::class, 'index'])->name('index');
    Route::post('/', [SerialNumberController::class, 'store'])->name('store');
    Route::get('{serial}', [SerialNumberController::class, 'show'])->whereNumber('serial')->name('show');
    Route::patch('{serial}', [SerialNumberController::class, 'update'])->whereNumber('serial')->name('update');
    Route::delete('{serial}', [SerialNumberController::class, 'destroy'])->whereNumber('serial')->name('destroy');
    Route::get('{serial}/images/{field}', [SerialNumberController::class, 'image'])->whereNumber('serial')->where('field', 'image')->name('image');
});
