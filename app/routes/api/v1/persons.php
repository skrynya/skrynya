<?php

use App\Http\Controllers\Api\V1\PersonController;
use Illuminate\Support\Facades\Route;

Route::prefix('organizations/{organization}/persons')->where(['organization' => '[0-9]+', 'person' => '[0-9]+'])->name('persons.')->group(function (): void {
    Route::get('/', [PersonController::class, 'index'])->name('index');
    Route::post('/', [PersonController::class, 'store'])->name('store');
    Route::get('{person}', [PersonController::class, 'show'])->name('show');
    Route::patch('{person}', [PersonController::class, 'update'])->name('update');
    Route::get('{person}/related/{section}', [PersonController::class, 'related'])->whereIn('section', ['owned_vehicles', 'owned_containers', 'owned_items', 'owned_serials', 'carried_items'])->name('related');
    Route::get('{person}/media/{field}', [PersonController::class, 'image'])->whereIn('field', ['image'])->name('image');
});
