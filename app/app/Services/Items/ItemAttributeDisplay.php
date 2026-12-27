<?php

namespace App\Services\Items;

use App\Enums\Items\CustomAttributeType as Type;
use App\Models\Items\CustomAttribute;
use Illuminate\Support\Facades\Lang;

final class ItemAttributeDisplay
{
    /** @param array<string,string> $countries
     * @param  array<string,string>  $currencies
     */
    public static function label(CustomAttribute $attribute, mixed $value, array $countries = [], array $currencies = []): ?string
    {
        if ($attribute->type->hasOptions()) {
            $labels = array_filter($attribute->translated_options, 'is_string');
            if (is_string($value)) {
                return $labels[$value] ?? $value;
            }
            if ($attribute->type === Type::MULTI_SELECT && is_array($value)) {
                return implode(', ', array_map(fn ($option) => is_scalar($option) ? ($labels[(string) $option] ?? (string) $option) : '', $value));
            }

            return null;
        }

        return match ($attribute->type) {
            Type::COUNTRY => is_string($value) ? ($countries[$value] ?? $value) : null,
            Type::CURRENCY => is_string($value) ? ($currencies[$value] ?? $value) : null,
            Type::BOOLEAN => match ($value) {
                true, 1, '1', 'true' => Lang::string('item.yes'),
                false, 0, '0', 'false' => Lang::string('item.no'),
                default => null,
            },
            default => null,
        };
    }
}
