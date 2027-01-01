<?php

use App\Http\Controllers\SerialNumbers\SerialNumberController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('serial-numbers')->name('serial-numbers.')->group(function (): void {
    Route::get('/', [SerialNumberController::class, 'index'])->name('index');
    Route::get('{organization}', [SerialNumberController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [SerialNumberController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{serial}', [SerialNumberController::class, 'show'])->whereNumber(['organization', 'serial'])->name('show');
    Route::patch('{organization}/{serial}', [SerialNumberController::class, 'update'])->whereNumber(['organization', 'serial'])->name('update');
    Route::delete('{organization}/{serial}', [SerialNumberController::class, 'destroy'])->whereNumber(['organization', 'serial'])->name('destroy');
    Route::get('{organization}/{serial}/images/{field}', [SerialNumberController::class, 'image'])->whereNumber(['organization', 'serial'])->where('field', 'image')->name('image');
});
