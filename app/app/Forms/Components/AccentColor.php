<?php

namespace App\Forms\Components;

use Skrynya\Laravel\FormSchema\Contracts\FormComponent;

final readonly class AccentColor implements FormComponent
{
    public function identifier(): string
    {
        return 'accent-color';
    }
}
