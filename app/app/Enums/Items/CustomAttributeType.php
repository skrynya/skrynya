<?php

namespace App\Enums\Items;

enum CustomAttributeType: string
{
    case TEXT = 'text';
    case NUMBER = 'number';
    case SELECT = 'select';
    case MULTI_SELECT = 'multi_select';
    case BOOLEAN = 'boolean';
    case DATE = 'date';
    case TEXTAREA = 'textarea';
    case COUNTRY = 'country';
    case DIMENSION = 'dimension';
}
