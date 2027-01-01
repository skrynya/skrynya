<?php

namespace App\Services\BulkOperations;

enum BulkEntity: string
{
    case Items = 'items';
    case Containers = 'containers';
    case Equipment = 'equipments';
    case Serials = 'serial-numbers';

    /** @return list<string> */
    public function fields(): array
    {
        return match ($this) {
            self::Items => ['category_ids', 'tag_ids', 'tags_mode', 'brand_id', 'item_type_id', 'unit_of_measurement_id', 'country_id'],
            self::Containers => ['container_type_id', 'is_active', 'parent'],
            self::Equipment => ['equipment_type_id', 'parent', 'order_type'],
            self::Serials => ['status', 'item_id'],
        };
    }
}
