<?php

namespace App\Services\Catalog;

/** PostgreSQL projection shared by color-family filters and facets. */
final class CatalogColorExpression
{
    /**
     * PostgreSQL hue calculation. The column is fixed by CatalogKind, never client input.
     *
     * @return literal-string
     */
    public static function forKind(CatalogKind $kind): string
    {
        $column = match ($kind) {
            CatalogKind::ItemTypes => 'item_types.color',
            CatalogKind::ContainerTypes => 'container_types.color',
            CatalogKind::EquipmentTypes => 'equipment_types.color',
            default => $kind->value.'.color',
        };

        return 'skrynya_color_family('.$column.')';
    }
}
