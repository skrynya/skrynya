<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Onboarding\Onboarding;
use Skrynya\Laravel\Onboarding\Services\OnboardingState;

it('loads the published onboarding migration while first-run setup remains inactive', function (): void {
    $row = DB::table(OnboardingState::TABLE)->where('singleton', 'installation')->first();

    expect(Schema::hasTable('installation_readiness'))->toBeFalse();

    expect($row)->not->toBeNull()
        ->and($row->revision)->toBeString()
        ->and($row->completed_at)->toBeNull()
        ->and(config('onboarding.enabled'))->toBeFalse()
        ->and(app(Onboarding::class)->status())->toBe(['status' => 'disabled'])
        ->and(Route::has('onboarding.complete'))->toBeTrue();
    $this->getJson(route('onboarding.status'))->assertOk()->assertJson(['status' => 'disabled']);
});
