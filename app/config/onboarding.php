<?php

use App\Onboarding\AccountStep;
use App\Onboarding\FreshInstallation;
use App\Onboarding\OrganizationStep;

return [
    // Explicitly enable first-run onboarding in the host application.
    'enabled' => (bool) env('ONBOARDING_ENABLED', true),

    // Required class implementing InstallationEligibility. It must check that
    // this installation can safely be initialized, including existing users.
    'eligibility' => FreshInstallation::class,

    // Ordered class names implementing OnboardingStep.
    'steps' => [AccountStep::class, OrganizationStep::class],

    // Explicit list of Eloquent models annotated with OnboardingPreset.
    'preset_models' => [],
    'preset_directory' => database_path(),

    // Increment whenever step semantics or preset contents change.
    'flow_version' => '3',

    // Host-owned page, not a package-provided design.
    'page' => '/onboarding',

    // Additional middleware for explicitly registered HTTP endpoints.
    'middleware' => [],

    'max_payload_bytes' => 262144,
    'load_migrations' => true,
];
