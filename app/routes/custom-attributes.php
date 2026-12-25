<?php

use App\Http\Controllers\CustomAttribute\CustomAttributeController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('custom-attributes')->name('custom-attributes.')->group(function (): void {
    Route::get('/', [CustomAttributeController::class, 'index'])->name('index');
    Route::get('{organization}', [CustomAttributeController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [CustomAttributeController::class, 'store'])->whereNumber('organization')->name('store');
    Route::patch('{organization}/{attribute}', [CustomAttributeController::class, 'update'])->whereNumber(['organization', 'attribute'])->name('update');
    Route::delete('{organization}/{attribute}', [CustomAttributeController::class, 'destroy'])->whereNumber(['organization', 'attribute'])->name('destroy');
});
