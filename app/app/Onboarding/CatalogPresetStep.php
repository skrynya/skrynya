<?php

namespace App\Onboarding;

use App\Onboarding\Rules\CatalogPresetDependencies;
use Skrynya\Laravel\Onboarding\Contracts\AppliesModelPresets;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;
use Skrynya\Laravel\Onboarding\Support\SelectedModelPreset;
use Skrynya\Laravel\Onboarding\Support\SetupContext;

abstract class CatalogPresetStep implements AppliesModelPresets
{
    public function __construct(private readonly CatalogPresetWriter $writer, private readonly ModelPresetRegistry $presets) {}

    public function rules(): array
    {
        return ['presets' => ['array', new CatalogPresetDependencies($this->presets, $this->key())]];
    }

    public function preview(#[\SensitiveParameter] array $data): array
    {
        return [];
    }

    public function apply(#[\SensitiveParameter] array $data, SetupContext $context): void
    {
        // The engine applies the selected model presets separately in dependency order.
    }

    public function applyPreset(SelectedModelPreset $preset, SetupContext $context): void
    {
        $this->writer->apply($preset, $context);
    }
}
