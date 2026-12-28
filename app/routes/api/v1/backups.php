<?php

use App\Http\Controllers\Api\V1\BackupController;
use App\Services\Backups\BackupArchives;
use Illuminate\Support\Facades\Route;

Route::prefix('backups')->name('backups.')->group(function (): void {
    Route::get('/', [BackupController::class, 'index'])->name('index');
    Route::post('/', [BackupController::class, 'store'])->middleware('throttle:api-backup-create')->name('store');
    Route::post('inspect', [BackupController::class, 'inspect'])->middleware('throttle:api-backup-inspect')->name('inspect');
    Route::post('restore', [BackupController::class, 'restore'])->middleware('throttle:api-backup-restore')->name('restore');
    Route::get('{filename}/download', [BackupController::class, 'download'])->where('filename', BackupArchives::FILENAME)->name('download');
    Route::delete('{filename}', [BackupController::class, 'destroy'])->where('filename', BackupArchives::FILENAME)->name('destroy');
});
