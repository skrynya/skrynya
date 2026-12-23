<?php

namespace App\Onboarding\Rules;

use App\Onboarding\CategoryPresetOrder;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;

final readonly class CatalogPresetDependencies implements ValidationRule
{
    public function __construct(private ModelPresetRegistry $presets, private string $step) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            $fail('laravel-onboarding::messages.invalid_input')->translate();

            return;
        }

        $selected = collect($this->presets->select($this->step, $value))->keyBy(fn ($selection) => $selection->preset->group);
        $types = array_column($selected->get('unit_types')?->records ?? [], 'code');
        $units = $selected->get('units')?->records ?? [];

        foreach ($units as $unit) {
            if (! in_array($unit['unit_type'], $types, true)) {
                $fail('laravel-onboarding::messages.invalid_input')->translate();

                return;
            }
        }

        if (CategoryPresetOrder::sort($selected->get('categories')?->records ?? []) === null) {
            $fail('laravel-onboarding::messages.invalid_input')->translate();
        }
    }
}
