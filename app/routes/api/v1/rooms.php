<?php

use App\Http\Controllers\Api\V1\RelatedInventoryController;
use App\Http\Controllers\Api\V1\RoomController;
use Illuminate\Support\Facades\Route;

// Room slugs are globally unique; lookup remains scoped to the caller's memberships.
Route::get('rooms/{url}', [RoomController::class, 'showByUrl'])
    ->where('url', '[A-Za-z0-9_-]{1,255}')
    ->name('rooms.by-url');

Route::prefix('organizations/{organization}/rooms')->where(['organization' => '[0-9]+'])->name('rooms.')->group(function (): void {
    Route::get('/', [RoomController::class, 'index'])->name('index');
    Route::post('/', [RoomController::class, 'store'])->name('store');
    Route::get('{room}', [RoomController::class, 'show'])->whereNumber('room')->name('show');
    Route::patch('{room}', [RoomController::class, 'update'])->whereNumber('room')->name('update');
    Route::delete('{room}', [RoomController::class, 'destroy'])->whereNumber('room')->name('destroy');
    Route::get('{room}/media/{field}', [RoomController::class, 'image'])->whereNumber('room')->whereIn('field', ['image', 'image_header'])->name('image');
    foreach (['equipment' => 'equipments', 'containers' => 'containers', 'items' => 'items', 'vehicles' => 'vehicles'] as $path => $relation) {
        Route::get('{room}/'.$path, [RelatedInventoryController::class, 'room'])->whereNumber('room')->defaults('relation', $relation)->name($path.'.index');
    }
});
