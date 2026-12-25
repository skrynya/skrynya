<?php

namespace App\Forms\Components;

use Skrynya\Laravel\FormSchema\Contracts\FormComponent;

final readonly class DimensionInput implements FormComponent
{
    public function identifier(): string
    {
        return 'dimension';
    }
}
