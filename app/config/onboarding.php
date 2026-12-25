<?php

use App\Http\Middleware\AuthenticateAfterInstallation;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Stickers\PrintTemplate;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Onboarding\AccountStep;
use App\Onboarding\CatalogStep;
use App\Onboarding\FreshInstallation;
use App\Onboarding\ItemCatalogStep;
use App\Onboarding\OrganizationStep;
use App\Onboarding\StorageCatalogStep;

return [
    // Explicitly enable first-run onboarding in the host application.
    'enabled' => (bool) env('ONBOARDING_ENABLED', true),

    // Required class implementing InstallationEligibility. It must check that
    // this installation can safely be initialized, including existing users.
    'eligibility' => FreshInstallation::class,

    // Ordered class names implementing OnboardingStep.
    'steps' => [AccountStep::class, CatalogStep::class, OrganizationStep::class, StorageCatalogStep::class, ItemCatalogStep::class],

    // Explicit list of Eloquent models annotated with OnboardingPreset.
    'preset_models' => [UnitOfMeasurementType::class, UnitOfMeasurement::class, Icon::class, Brand::class, Category::class, ContainerType::class, EquipmentType::class, PrintTemplate::class, ItemType::class, Tag::class, CustomAttribute::class],
    'preset_directory' => database_path(),

    // Increment whenever step semantics or preset contents change.
    'flow_version' => '15',

    // Host-owned page, not a package-provided design.
    'page' => '/onboarding',

    // Additional middleware for explicitly registered HTTP endpoints.
    'middleware' => [AuthenticateAfterInstallation::class],

    // Two individually bounded 128 KiB raster logos, base64-encoded, plus presets.
    'max_payload_bytes' => 512 * 1024,
    'load_migrations' => true,
];
