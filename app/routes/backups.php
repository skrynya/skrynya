<?php

use App\Http\Controllers\Backups\BackupController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->prefix('backups')->name('backups.')->group(function (): void {
    Route::get('/', [BackupController::class, 'index'])->name('index');
    Route::post('/', [BackupController::class, 'create'])->name('create');
    Route::post('/inspect', [BackupController::class, 'inspect'])->middleware('throttle:10,1')->name('inspect');
    Route::post('/restore', [BackupController::class, 'restore'])->middleware('throttle:5,1')->name('restore');
    Route::get('/{filename}/download', [BackupController::class, 'download'])->name('download');
    Route::delete('/{filename}', [BackupController::class, 'delete'])->name('delete');
});
