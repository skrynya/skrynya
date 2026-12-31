<?php

namespace App\Services\Search;

use Illuminate\Database\Query\Grammars\Grammar;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;

/** Localized shelf label derived from its organization's equipment section. */
final class ShelfSearchExpression
{
    public static function forLocale(Grammar $grammar, string $locale): SearchExpression
    {
        $translations = SearchSelectors::translations(['friendly_name', 'name'], [$locale]);
        $names = array_map(fn (string $selector) => 'nullif('.$grammar->wrap('es.'.$selector).", '')", $translations);
        $names[] = "nullif(es.friendly_name, '')";
        $names[] = "case es.section when 'left' then ? when 'center' then ? when 'right' then ? else es.section end";

        return new SearchExpression(
            sprintf(<<<'SQL'
                (select replace(
                    replace(?, ':position', cast(shelfs.order_position as text)),
                    ':section', coalesce(%s)
                )
                from equipment_sections es
                where es.id = shelfs.equipment_section_id
                  and es.organization_id = shelfs.organization_id)
                SQL, implode(",\n        ", $names)),
            [
                __('equipment.shelf_name', locale: $locale),
                __('equipment.sections.left', locale: $locale),
                __('equipment.sections.center', locale: $locale),
                __('equipment.sections.right', locale: $locale),
            ],
        );
    }
}
