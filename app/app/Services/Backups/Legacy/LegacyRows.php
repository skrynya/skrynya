<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use App\Services\CustomAttributes\AttributeOptionDecorations;
use Illuminate\Support\Facades\Schema;
use Skrynya\Laravel\Gtin\Gtin;

final class LegacyRows
{
    /** @var array<string,array<string,true>> */
    private static array $columns = [];

    /**
     * @param  array<string,mixed>  $row
     * @return array<array-key,mixed>
     */
    public static function columns(string $table, array $row): array
    {
        $allowed = self::$columns[$table] ??= array_fill_keys(Schema::getColumnListing($table), true);
        $row = array_intersect_key($row, $allowed);
        foreach ($row as $key => $value) {
            if (is_array($value)) {
                // Empty translations/extra represent objects, while lists and geometry keep their original shape.
                $row[$key] = json_encode($value === [] && in_array($key, ['translations', 'extra'], true) ? (object) [] : $value, JSON_THROW_ON_ERROR);
            }
        }

        return $row;
    }

    /** @return array<array-key,mixed> */
    public static function object(mixed $value): array
    {
        if (is_string($value)) {
            $value = json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        }
        if ($value === null) {
            return [];
        }
        if (! is_array($value)) {
            throw new BackupFailure('legacy_reference');
        }

        return $value;
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<array-key,mixed>
     */
    public static function normalize(string $table, array $row, LegacyImportMap $map, int $organization, int $id): array
    {
        $extra = self::object($row['extra'] ?? null);
        $row['id'] = $id;
        $row['organization_id'] = $organization;
        $row['created_by_id'] = null;
        $row['updated_by_id'] = null;
        // Morph targets are resolved against the imported org, not arbitrary existing rows.
        if (in_array($table, ['containers', 'equipments'], true)) {
            $map->morph($row, 'parent_type', 'parent_id', $organization);
            $allowed = $table === 'equipments'
                ? ['location', 'floor', 'room']
                : ['location', 'floor', 'room', 'equipment', 'shelf', 'vehicle', 'container'];
            if (isset($row['parent_type']) && ! in_array($row['parent_type'], $allowed, true)) {
                throw new BackupFailure('legacy_reference');
            }
            if (($row['parent_type'] ?? null) === 'container') {
                $row['parent_container_id'] = null;
                $nestedParent = $row['parent_id'];
                $row['parent_type'] = null;
                $row['parent_id'] = null;
            }
        }
        if ($table === 'serial_numbers') {
            $map->morph($row, 'location_type', 'location_id', $organization);
        }
        foreach (LegacyImportMap::FOREIGN as $field => $target) {
            if (! isset($row[$field]) || ($field === 'location_id' && $table === 'serial_numbers') || ($field === 'parent_container_id' && ($row['parent_type'] ?? null) === 'container')) {
                continue;
            }
            $row[$field] = $map->get($target, $row[$field], $organization);
        }
        if (isset($nestedParent)) {
            $row['parent_container_id'] = $nestedParent;
        }
        if ($table === 'categories' && isset($row['parent_id'])) {
            $row['parent_id'] = $map->get('categories', $row['parent_id'], $organization);
        }
        if ($table === 'items' && isset($row['ean'])) {
            $gtin = new Gtin((string) $row['ean']);
            if (! $gtin->isValid()) {
                $extra['legacy_ean'] = $row['ean'];
                $row['ean'] = null;
            } else {
                $row['ean'] = $gtin->canonical14();
            }
        }
        if ($table === 'items') {
            foreach (['parent_item_id' => 'items', 'parent_container_id' => 'containers', 'location_id' => 'locations'] as $field => $target) {
                if (isset($extra[$field])) {
                    $extra[$field] = $map->get($target, $extra[$field], $organization);
                }
            }
        }
        if (isset($row['serial_number_id']) && isset($extra['serial_number_id'])) {
            $extra['serial_number_id'] = $map->get('serial_numbers', $extra['serial_number_id'], $organization);
            if ($extra['serial_number_id'] !== $row['serial_number_id']) {
                throw new BackupFailure('legacy_reference');
            }
        } elseif (isset($extra['serial_number_id']) && str_starts_with($table, 'item_')) {
            $row['serial_number_id'] = $extra['serial_number_id'] = $map->get('serial_numbers', $extra['serial_number_id'], $organization);
        }
        if ($table === 'custom_attributes') {
            $translations = self::object($row['translations'] ?? null);
            $options = self::object($row['options'] ?? null);
            foreach (AttributeOptionDecorations::read($options, $extra, $translations) as $field => $values) {
                if ($values !== []) {
                    $extra[$field] = $values;
                }
            }
            $row['translations'] = AttributeOptionDecorations::translationsWithoutDecorations($translations);
        }
        $row['extra'] = $extra;

        return $row;
    }
}
