<?php

use App\Http\Controllers\Api\V1\ContainerController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/containers')->whereNumber('organization')->name('containers.')->group(function (): void {
    Route::get('/', [ContainerController::class, 'index'])->name('index');
    Route::post('/', [ContainerController::class, 'store'])->name('store');
    Route::get('{container}', [ContainerController::class, 'show'])->whereNumber('container')->name('show');
    Route::patch('{container}', [ContainerController::class, 'update'])->whereNumber('container')->name('update');
    Route::delete('{container}', [ContainerController::class, 'destroy'])->whereNumber('container')->name('destroy');
    Route::get('{container}/contents', [ContainerController::class, 'contents'])->whereNumber('container')->name('contents');
    Route::post('{container}/contents', [ContainerController::class, 'add'])->whereNumber('container')->name('add-content');
    Route::delete('{container}/contents/{placement}', [ContainerController::class, 'remove'])->whereNumber(['container', 'placement'])->name('remove-content');
    Route::get('{container}/children', [ContainerController::class, 'children'])->whereNumber('container')->name('children');
    Route::get('{container}/images/{field}', [ContainerController::class, 'image'])->whereNumber('container')->whereIn('field', ['image', 'image_header'])->name('image');
});
