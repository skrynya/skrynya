<?php

namespace App\Onboarding;

use App\Models\General\UnitOfMeasurement;
use Illuminate\Support\Facades\Lang;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;

final readonly class CatalogPresetReader
{
    public function __construct(private ModelPresetRegistry $registry) {}

    /** @return list<array<string, mixed>> */
    public function groups(string $locale): array
    {
        $groups = [];
        $typeColors = [];
        foreach ($this->registry->forKey('catalog') as $preset) {
            $options = [];
            foreach ($preset->catalog()->all($preset->group) as $record) {
                $key = $preset->attribute->key;
                $label = $preset->attribute->label;
                $labelText = $record['translations'][$locale][$label]
                    ?? $record['translations'][config('app.fallback_locale')][$label]
                    ?? $record[$label];

                $option = [
                    'value' => $record[$key],
                    'label' => explode('|', $labelText)[0],
                    'icon' => $record['icon'] ?? $preset->attribute->icon,
                ];
                if ($preset->group === 'unit_types') {
                    $typeColors[$record['code']] = $record['color'] ?? null;
                    $option['color'] = $record['color'] ?? null;
                }
                if ($preset->model === UnitOfMeasurement::class) {
                    $option['color'] = $typeColors[$record['unit_type']] ?? null;
                    $option['dependency'] = ['group' => 'unit_types', 'value' => $record['unit_type']];
                }
                $options[] = $option;
            }

            $groups[] = [
                'key' => $preset->group,
                'label' => Lang::get('onboarding_presets.'.$preset->group, [], $locale),
                'icon' => $preset->attribute->icon,
                'options' => $options,
            ];
        }

        return $groups;
    }
}
