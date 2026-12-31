<?php

use App\Http\Controllers\Persons\PersonController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('persons')->name('persons.')->group(function (): void {
    Route::get('/', [PersonController::class, 'index'])->name('index');
    Route::get('{organization}', [PersonController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [PersonController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{person}', [PersonController::class, 'show'])->whereNumber(['organization', 'person'])->name('show');
    Route::patch('{organization}/{person}', [PersonController::class, 'update'])->whereNumber(['organization', 'person'])->name('update');
    Route::get('{organization}/{person}/media/{field}', [PersonController::class, 'image'])->whereNumber(['organization', 'person'])->whereIn('field', ['image'])->name('image');
});
