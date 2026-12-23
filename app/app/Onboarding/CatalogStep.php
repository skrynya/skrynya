<?php

namespace App\Onboarding;

use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use App\Onboarding\Rules\MeasurementPresetDependencies;
use LogicException;
use Skrynya\Laravel\LocalizationData\Onboarding\LocalizationDataStep;
use Skrynya\Laravel\Onboarding\Contracts\AppliesModelPresets;
use Skrynya\Laravel\Onboarding\Support\SelectedModelPreset;
use Skrynya\Laravel\Onboarding\Support\SetupContext;

final class CatalogStep implements AppliesModelPresets
{
    public const POSITION = 3;

    public function __construct(private readonly LocalizationDataStep $localization) {}

    public function key(): string
    {
        return 'catalog';
    }

    public function rules(): array
    {
        return [
            'reference' => $this->localization->rules()['presets'],
            'presets' => ['array', app(MeasurementPresetDependencies::class)],
        ];
    }

    public function preview(#[\SensitiveParameter] array $data): array
    {
        // Localization uses its own trusted plan; the onboarding package adds model preset digests.
        return $this->localization->preview(['presets' => $data['reference'] ?? []]);
    }

    public function apply(#[\SensitiveParameter] array $data, SetupContext $context): void
    {
        $this->localization->apply(['presets' => $data['reference'] ?? []], $context);
        // Model presets are applied by the package in declared dependency order.
    }

    public function applyPreset(SelectedModelPreset $preset, SetupContext $context): void
    {
        $connection = $context->connection->getName();

        foreach ($preset->records as $record) {
            match ($preset->preset->model) {
                UnitOfMeasurementType::class => UnitOfMeasurementType::on($connection)->firstOrCreate(
                    ['code' => $record['code']],
                    $record,
                ),
                UnitOfMeasurement::class => $this->applyUnit($record, $connection),
                default => throw new LogicException('Unsupported catalog preset model.'),
            };
        }
    }

    private function applyUnit(array $record, string $connection): void
    {
        $type = UnitOfMeasurementType::on($connection)->where('code', $record['unit_type'])->firstOrFail();

        UnitOfMeasurement::on($connection)->firstOrCreate(
            ['name' => $record['name']],
            [...$record, 'unit_of_measurement_type_id' => $type->getKey()],
        );
    }
}
