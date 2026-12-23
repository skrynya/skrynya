<?php

namespace App\Onboarding;

use Skrynya\Laravel\LocalizationData\Onboarding\LocalizationDataStep;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;
use Skrynya\Laravel\Onboarding\Support\SetupContext;

final class CatalogStep extends CatalogPresetStep
{
    public const POSITION = 2;

    public const KEY = 'catalog';

    public function __construct(CatalogPresetWriter $writer, ModelPresetRegistry $presets, private readonly LocalizationDataStep $localization)
    {
        parent::__construct($writer, $presets);
    }

    public function key(): string
    {
        return self::KEY;
    }

    public function rules(): array
    {
        return [...parent::rules(), 'reference' => $this->localization->rules()['presets']];
    }

    public function preview(#[\SensitiveParameter] array $data): array
    {
        return $this->localization->preview(['presets' => $data['reference'] ?? []]);
    }

    public function apply(#[\SensitiveParameter] array $data, SetupContext $context): void
    {
        $this->localization->apply(['presets' => $data['reference'] ?? []], $context);
    }
}
