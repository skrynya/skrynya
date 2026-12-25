<?php

use App\Http\Controllers\Floor\FloorController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('floors')->name('floors.')->group(function (): void {
    Route::get('/', [FloorController::class, 'index'])->name('index');
    Route::get('{organization}', [FloorController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [FloorController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{floor}', [FloorController::class, 'show'])->whereNumber(['organization', 'floor'])->name('show');
    Route::patch('{organization}/{floor}', [FloorController::class, 'update'])->whereNumber(['organization', 'floor'])->name('update');
    Route::delete('{organization}/{floor}', [FloorController::class, 'destroy'])->whereNumber(['organization', 'floor'])->name('destroy');
    Route::get('{organization}/{floor}/media/{field}', [FloorController::class, 'image'])->whereNumber(['organization', 'floor'])->whereIn('field', ['image', 'image_header'])->name('image');
});
