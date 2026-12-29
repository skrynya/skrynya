<?php

use App\Http\Controllers\Container\ContainerController;
use App\Http\Controllers\Container\ContainerLayoutController;
use App\Services\Containers\ContainerLink;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->get('/container/{containerType}/{code}', [ContainerController::class, 'showByCode'])
    ->where(['containerType' => ContainerLink::SEGMENT, 'code' => ContainerLink::SEGMENT])
    ->name('containers.show');

Route::middleware(['auth', 'verified'])->prefix('containers')->name('containers.')->group(function (): void {
    Route::get('/', [ContainerController::class, 'index'])->name('index');
    Route::prefix('{organization}')->whereNumber('organization')->group(function (): void {
        Route::get('/', [ContainerController::class, 'index'])->name('organization');
        Route::post('/', [ContainerController::class, 'store'])->name('store');
        Route::get('draft', [ContainerController::class, 'draft'])->name('draft');
        Route::post('draft/select', [ContainerController::class, 'select'])->name('draft-select')->block();
        Route::delete('draft', [ContainerController::class, 'clear'])->name('draft-clear')->block();
        Route::post('draft/{container}', [ContainerController::class, 'attachDraft'])->whereNumber('container')->name('draft-attach')->block();
        Route::post('draft', [ContainerController::class, 'storeDraft'])->name('draft-store')->block();
        Route::get('{container}', [ContainerController::class, 'show'])->whereNumber('container')->name('show-id');
        Route::patch('{container}', [ContainerController::class, 'update'])->whereNumber('container')->name('update');
        Route::delete('{container}', [ContainerController::class, 'destroy'])->whereNumber('container')->name('destroy');
        Route::get('{container}/images/{field}', [ContainerController::class, 'image'])->whereNumber('container')->whereIn('field', ['image', 'image_header'])->name('image');
        Route::patch('{container}/layout', [ContainerLayoutController::class, 'update'])->whereNumber('container')->name('layout.update');
        Route::delete('{container}/contents/{placement}', [ContainerController::class, 'remove'])->whereNumber(['container', 'placement'])->name('remove-content');
    });
});
