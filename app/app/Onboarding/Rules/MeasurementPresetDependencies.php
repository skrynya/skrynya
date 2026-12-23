<?php

namespace App\Onboarding\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;

final readonly class MeasurementPresetDependencies implements ValidationRule
{
    public function __construct(private ModelPresetRegistry $presets) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            $fail('laravel-onboarding::messages.invalid_input')->translate();

            return;
        }

        $selected = collect($this->presets->select('catalog', $value))->keyBy(fn ($selection) => $selection->preset->group);
        $types = array_column($selected->get('unit_types')?->records ?? [], 'code');
        $units = $selected->get('units')?->records ?? [];

        foreach ($units as $unit) {
            if (! in_array($unit['unit_type'], $types, true)) {
                $fail('laravel-onboarding::messages.invalid_input')->translate();

                return;
            }
        }
    }
}
