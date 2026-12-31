<?php

namespace App\Services\Search;

use App\Models\Floor\Floor;
use App\Models\General\Person;
use App\Models\Room\Room;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Query\Grammars\Grammar;

/** Searchable values that cannot be represented by ordinary column selectors. */
final class SpatialSearchExpressions
{
    /** @return list<SearchExpression> */
    public static function forModel(string $model, Grammar $grammar): array
    {
        return match ($model) {
            Floor::class => [new SearchExpression('cast(floor_number as text)'), ...self::localized(FloorSearchExpression::forLocale(...))],
            Room::class => [new SearchExpression('cast(room_number as text)')],
            Person::class => [
                new SearchExpression("concat_ws(' ', persons.first_name, persons.middle_name, persons.last_name)"),
                new SearchExpression("concat_ws(' ', persons.first_name, persons.last_name)"),
                new SearchExpression("concat_ws(' ', persons.last_name, persons.first_name, persons.middle_name)"),
            ],
            Vehicle::class => [new SearchExpression("vehicles.extra::jsonb -> 'directory_service' ->> 'registration_plate'")],
            Shelf::class => [new SearchExpression('cast(order_position as text)'), ...self::localized(fn (string $locale) => ShelfSearchExpression::forLocale($grammar, $locale))],
            default => [],
        };
    }

    /**
     * @param  callable(string): SearchExpression  $label
     * @return list<SearchExpression>
     */
    private static function localized(callable $label): array
    {
        return array_map($label, array_values(config('database_search.locales')));
    }
}
