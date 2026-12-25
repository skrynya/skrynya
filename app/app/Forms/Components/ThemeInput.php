<?php

namespace App\Forms\Components;

use Skrynya\Laravel\FormSchema\Contracts\FormComponent;

final readonly class ThemeInput implements FormComponent
{
    public function identifier(): string
    {
        return 'theme';
    }
}
