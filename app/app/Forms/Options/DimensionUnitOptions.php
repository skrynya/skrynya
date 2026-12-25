<?php

namespace App\Forms\Options;

use Skrynya\Laravel\FormSchema\Contracts\FormOptionsProvider;
use Skrynya\Laravel\FormSchema\Data\FormContext;
use Skrynya\Laravel\FormSchema\Data\FormOption;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;

final class DimensionUnitOptions implements FormOptionsProvider
{
    public function options(FormContext $context): iterable
    {
        foreach (DimensionUnit::cases() as $unit) {
            yield new FormOption($unit->value, labelKey: 'measurements.units.'.$unit->value);
        }
    }
}
