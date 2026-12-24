<?php

namespace App\Services\SystemSettings;

use App\Models\General\UnitOfMeasurementType;
use Skrynya\Laravel\FormSchema\Contracts\FormOptionsProvider;
use Skrynya\Laravel\FormSchema\Data\FormContext;
use Skrynya\Laravel\FormSchema\Data\FormOption;

final class UnitTypeOptions implements FormOptionsProvider
{
    public function options(FormContext $context): iterable
    {
        foreach (UnitOfMeasurementType::query()->orderBy('name')->get() as $type) {
            yield new FormOption((string) $type->id, label: $type->translated_name);
        }
    }
}
