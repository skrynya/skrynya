<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Onboarding\OnboardingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ShowController extends Controller
{
    public function __invoke(OnboardingService $onboarding): Response|RedirectResponse
    {
        $data = $onboarding->pageData();

        return $data === null
            ? redirect()->route('login')
            : Inertia::render('onboarding/Index', $data);
    }
}
