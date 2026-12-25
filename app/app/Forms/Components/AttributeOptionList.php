<?php

namespace App\Forms\Components;

use Skrynya\Laravel\FormSchema\Contracts\FormComponent;

final readonly class AttributeOptionList implements FormComponent
{
    public function identifier(): string
    {
        return 'attribute-options';
    }
}
