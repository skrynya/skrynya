<?php

use App\Http\Controllers\BulkInventoryController;
use App\Services\BulkOperations\BulkEntity;
use Illuminate\Support\Facades\Route;

foreach (BulkEntity::cases() as $entity) {
    Route::match(['patch', 'delete'], 'organizations/{organization}/'.$entity->value.'/bulk', [BulkInventoryController::class, 'api'])
        ->whereNumber('organization')->defaults('entity', $entity->value)->name($entity->value.'.bulk');
}
