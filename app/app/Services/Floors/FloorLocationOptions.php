<?php

namespace App\Services\Floors;

use Skrynya\Laravel\FormSchema\Contracts\FormOptionsProvider;
use Skrynya\Laravel\FormSchema\Data\FormContext;
use Skrynya\Laravel\FormSchema\Data\FormOption;

final class FloorLocationOptions implements FormOptionsProvider
{
    public function options(FormContext $context): iterable
    {
        foreach ($context->context['locations'] ?? [] as $location) {
            yield new FormOption($location['id'], $location['name']);
        }
    }
}
