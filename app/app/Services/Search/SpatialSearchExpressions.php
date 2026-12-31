<?php

namespace App\Services\Search;

use App\Models\Floor\Floor;
use App\Models\Room\Room;
use App\Models\Storage\Shelf;

/** Generated storage labels have no physical name column. Keep both UI languages searchable. */
final class SpatialSearchExpressions
{
    /** @return list<literal-string> */
    public static function forModel(string $model): array
    {
        return match ($model) {
            Floor::class => ['cast(floor_number as text)', "concat('Поверх №', floor_number)", "concat('Floor #', floor_number)"],
            Room::class => ['cast(room_number as text)'],
            Shelf::class => [
                'cast(order_position as text)',
                <<<'SQL'
                (select concat(coalesce(nullif(es.translations->'uk'->>'friendly_name', ''), nullif(es.translations->'friendly_name'->>'uk', ''), nullif(es.translations->'uk'->>'name', ''), nullif(es.translations->'name'->>'uk', ''), nullif(es.friendly_name, ''), case es.section when 'left' then 'Ліва секція' when 'center' then 'Центральна секція' when 'right' then 'Права секція' else es.section end), ' №', shelfs.order_position) from equipment_sections es where es.id = shelfs.equipment_section_id and es.organization_id = shelfs.organization_id)
                SQL,
                <<<'SQL'
                (select concat(coalesce(nullif(es.translations->'en'->>'friendly_name', ''), nullif(es.translations->'friendly_name'->>'en', ''), nullif(es.translations->'en'->>'name', ''), nullif(es.translations->'name'->>'en', ''), nullif(es.friendly_name, ''), case es.section when 'left' then 'Left section' when 'center' then 'Center section' when 'right' then 'Right section' else es.section end), ' #', shelfs.order_position) from equipment_sections es where es.id = shelfs.equipment_section_id and es.organization_id = shelfs.organization_id)
                SQL,
            ],
            default => [],
        };
    }
}
