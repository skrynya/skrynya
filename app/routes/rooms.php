<?php

use App\Http\Controllers\Room\RoomController;
use App\Http\Controllers\Room\RoomLayoutController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('rooms')->name('rooms.')->group(function (): void {
    Route::get('/', [RoomController::class, 'index'])->name('index');
    Route::get('{organization}', [RoomController::class, 'index'])->whereNumber('organization')->name('organization');
    Route::post('{organization}', [RoomController::class, 'store'])->whereNumber('organization')->name('store');
    Route::get('{organization}/{room}', [RoomController::class, 'show'])->whereNumber(['organization', 'room'])->name('show');
    Route::patch('{organization}/{room}', [RoomController::class, 'update'])->whereNumber(['organization', 'room'])->name('update');
    Route::patch('{organization}/{room}/layout/shape', [RoomLayoutController::class, 'shape'])->whereNumber(['organization', 'room'])->name('layout.shape');
    Route::patch('{organization}/{room}/layout', [RoomLayoutController::class, 'update'])->whereNumber(['organization', 'room'])->name('layout.update');
    Route::delete('{organization}/{room}', [RoomController::class, 'destroy'])->whereNumber(['organization', 'room'])->name('destroy');
    Route::get('{organization}/{room}/media/{field}', [RoomController::class, 'image'])->whereNumber(['organization', 'room'])->whereIn('field', ['image', 'image_header'])->name('image');
});
