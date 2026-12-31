<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;

/** Explicit scene projection; no Inertia form metadata or web URLs. */
final class SpatialLayoutResource
{
    /**
     * @param  array<string,mixed>  $scene
     * @return array<array-key,mixed>
     */
    public static function enclosure(Container|Room $row, array $scene, bool $canEditLayout): array
    {
        return [
            ...self::surface($row->id, $row instanceof Room ? 'room' : 'container', $scene['label'], ['width' => $scene['width'], 'height' => $scene['height'], 'depth' => $scene['depth']], $scene['objects'], $canEditLayout),
            ...($row instanceof Room ? ['footprint' => $scene['footprint'] === null ? null : array_map(fn (array $point) => ['x' => $point['x'], 'z' => $point['z']], $scene['footprint'])] : []),
        ];
    }

    /**
     * @param  array<string,mixed>  $scene
     * @return array<array-key,mixed>
     */
    public static function equipment(Equipment $row, array $scene, bool $canEditLayout): array
    {
        return [
            ...self::surface($row->id, 'equipment', $row->translated_friendly_name, $scene['dimension'], $scene['objects'], $canEditLayout),
            'thickness_mm' => $scene['thickness'],
            'order_type' => $scene['order'],
            'has_back_wall' => $scene['hasBackWall'],
            'wall_color' => $scene['wallColor'],
            'sections' => array_map(fn (array $section) => self::section($section, $scene['wallColor'], $canEditLayout), $scene['sections']),
        ];
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<array-key,mixed>
     */
    public static function shelf(array $row, ?string $wallColor, bool $canEditLayout): array
    {
        return [
            ...self::surface($row['id'], 'shelf', $row['name'], $row['dimension'], $row['objects'], $canEditLayout),
            'order_position' => $row['order'],
            'thickness_mm' => $row['thickness'],
            'wall_color' => $wallColor,
            'walls' => $row['walls'],
        ];
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<array-key,mixed>
     */
    private static function section(array $row, ?string $wallColor, bool $canEditLayout): array
    {
        return [
            'id' => $row['id'], 'code' => $row['code'], 'name' => $row['name'],
            'dimension_mm' => $row['dimension'], 'thickness_mm' => $row['thickness'],
            'shelves' => array_map(fn (array $shelf) => self::shelf($shelf, $wallColor, $canEditLayout), $row['shelves']),
        ];
    }

    /**
     * @param  array<string,mixed>  $dimension
     * @param  array<array-key,array<string,mixed>>  $objects
     * @return array<array-key,mixed>
     */
    private static function surface(int $id, string $kind, string $name, array $dimension, array $objects, bool $canEditLayout): array
    {
        return [
            'id' => $id, 'kind' => $kind, 'name' => $name, 'dimension_mm' => $dimension,
            'objects' => array_values(array_map(fn (array $entry) => self::object($entry, $canEditLayout), array_filter($objects, fn ($entry) => $entry['included'] && $entry['pose'] !== null))),
        ];
    }

    /**
     * @param  array<string,mixed>  $entry
     * @return array<array-key,mixed>
     */
    private static function object(array $entry, bool $canEditLayout): array
    {
        $pose = $entry['pose'];

        return [
            'key' => $entry['key'], 'kind' => $entry['kind'], 'id' => $entry['id'],
            'placement_id' => $entry['placementId'] ?? null,
            'name' => $entry['name'], 'quantity' => $entry['quantity'],
            'serial_number_id' => $entry['serialNumberId'] ?? null,
            'serial_number' => $entry['serial'], 'bundle_instance_id' => $entry['bundleInstanceId'] ?? null,
            'image' => $entry['image'], 'dimension_mm' => $entry['dimension'],
            'generation' => $pose['generation'], 'revision' => $pose['revision'],
            'capabilities' => ['canEditPosition' => $canEditLayout && $entry['editable']],
            'position' => ['x' => $pose['x'], 'z' => $pose['z'], 'y_mm' => $pose['yMm'], 'yaw' => $pose['yaw'], 'pitch' => $pose['pitch']],
        ];
    }
}
