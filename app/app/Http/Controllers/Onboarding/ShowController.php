<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Onboarding\OnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ShowController extends Controller
{
    public function __invoke(Request $request, OnboardingService $onboarding): Response|RedirectResponse
    {
        $data = $onboarding->pageData();

        return $data === null
            ? redirect()->route($request->user() ? 'dashboard' : 'login')
            : Inertia::render('onboarding/Index', $data);
    }
}
