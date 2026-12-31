<?php

use App\Http\Controllers\Api\V1\GlobalSearchController;
use Illuminate\Support\Facades\Route;

Route::get('organizations/{organization}/search', GlobalSearchController::class)
    ->whereNumber('organization')->name('search.index');
