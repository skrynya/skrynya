<?php

namespace App\Onboarding;

use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Category;
use Illuminate\Support\Facades\Lang;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;

final readonly class CatalogPresetReader
{
    public function __construct(private ModelPresetRegistry $registry) {}

    /**
     * @param  array<array-key,mixed>  $steps
     * @return list<array<string, mixed>>
     */
    public function groups(string $locale, array $steps): array
    {
        $groups = [];
        $typeColors = [];
        foreach ($steps as $step) {
            foreach ($this->registry->forKey($step) as $preset) {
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
                        'icon' => $preset->model === Icon::class ? $record['name'] : ($record['icon'] ?? $preset->attribute->icon),
                        'color' => $record['color'] ?? null,
                    ];
                    if ($preset->group === 'unit_types') {
                        $typeColors[$record['code']] = $record['color'] ?? null;
                    }
                    if ($preset->model === UnitOfMeasurement::class) {
                        $option['color'] = $typeColors[$record['unit_type']] ?? null;
                        $option['dependency'] = ['group' => 'unit_types', 'value' => $record['unit_type']];
                    }
                    if ($preset->model === Category::class && isset($record['parent_name'])) {
                        $option['dependency'] = ['group' => 'categories', 'value' => $record['parent_name']];
                    }
                    $options[] = $option;
                }

                $groups[] = [
                    'key' => $preset->group,
                    'step' => $step,
                    'label' => Lang::get('onboarding_presets.'.$preset->group, [], $locale),
                    'icon' => $preset->attribute->icon,
                    'options' => $options,
                ];
            }

        }

        return $groups;
    }
}
