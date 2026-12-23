<?php

use App\Http\Controllers\Onboarding\ShowController;
use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\Onboarding\Http\OnboardingRoutes;

Route::get('/onboarding', ShowController::class)->name('onboarding.show');

OnboardingRoutes::register();
