<?php

use App\Http\Controllers\Api\V1\ChangelogController;
use Illuminate\Support\Facades\Route;

Route::get('changelog', ChangelogController::class)->name('changelog.index');
