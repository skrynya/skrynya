<?php

use App\Http\Controllers\Api\V1\CustomAttributeController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/custom-attributes')->whereNumber('organization')->name('custom-attributes.')->group(function (): void {
    Route::get('/', [CustomAttributeController::class, 'index'])->name('index');
    Route::post('/', [CustomAttributeController::class, 'store'])->name('store');
    Route::get('{attribute}', [CustomAttributeController::class, 'show'])->whereNumber('attribute')->name('show');
    Route::patch('{attribute}', [CustomAttributeController::class, 'update'])->whereNumber('attribute')->name('update');
    Route::delete('{attribute}', [CustomAttributeController::class, 'destroy'])->whereNumber('attribute')->name('destroy');
});
