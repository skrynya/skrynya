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
    case CURRENCY = 'currency';
    case COLOR = 'color';
    case DIMENSION = 'dimension';

    public function hasOptions(): bool
    {
        return match ($this) {
            self::SELECT, self::MULTI_SELECT => true,
            default => false,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::TEXT => 'align-left',
            self::NUMBER => 'hash',
            self::SELECT => 'list',
            self::MULTI_SELECT => 'list-checks',
            self::BOOLEAN => 'toggle-left',
            self::DATE => 'calendar',
            self::TEXTAREA => 'file-text',
            self::COUNTRY => 'globe',
            self::CURRENCY => 'banknote',
            self::COLOR => 'palette',
            self::DIMENSION => 'ruler',
        };
    }
}
