<?php

use App\Http\Controllers\BulkInventoryController;
use App\Services\BulkOperations\BulkEntity;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    foreach (BulkEntity::cases() as $entity) {
        Route::match(['patch', 'delete'], $entity->value.'/{organization}/bulk', [BulkInventoryController::class, 'web'])
            ->whereNumber('organization')->defaults('entity', $entity->value)->name($entity->value.'.bulk');
    }
});
