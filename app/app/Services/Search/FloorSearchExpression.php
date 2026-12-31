<?php

namespace App\Services\Search;

/** Localized label derived from the floor number. */
final class FloorSearchExpression
{
    public static function forLocale(string $locale): SearchExpression
    {
        return new SearchExpression(
            "replace(?, ':number', cast(floor_number as text))",
            [__('floor.floor_number', locale: $locale)],
        );
    }
}
