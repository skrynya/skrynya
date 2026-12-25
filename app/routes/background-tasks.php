<?php

use App\Http\Controllers\BackgroundTasks\BackgroundTaskController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('background-tasks')->name('background-tasks.')->group(function (): void {
    Route::get('/', BackgroundTaskController::class)->name('index');

    Route::middleware('throttle:60,1')->prefix('data')->group(function (): void {
        (require __DIR__.'/background-task-endpoints.php')();
    });
});
