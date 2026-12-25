<?php

namespace App\Services\Rooms;

use Skrynya\Laravel\FormSchema\Contracts\FormOptionsProvider;
use Skrynya\Laravel\FormSchema\Data\FormContext;
use Skrynya\Laravel\FormSchema\Data\FormOption;

final class RoomFloorOptions implements FormOptionsProvider
{
    public function options(FormContext $context): iterable
    {
        foreach ($context->context['floors'] ?? [] as $floor) {
            yield new FormOption($floor['id'], $floor['label']);
        }
    }
}
