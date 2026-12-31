<?php

namespace App\Services\Equipment;

use App\Models\Storage\Shelf;

final class ShelfWalls
{
    public const SIDES = ['left', 'right', 'top'];

    /** @return array<array-key,mixed> */
    public static function read(Shelf $shelf): array
    {
        $extra = $shelf->getExtraArray();
        $walls = $extra['layout_walls'] ?? $extra['walls'] ?? [];
        $result = [];
        foreach (self::SIDES as $side) {
            $wall = is_array($walls) ? ($walls[$side] ?? false) : false;
            $enabled = is_array($wall) ? ($wall['enabled'] ?? $wall['visible'] ?? false) : $wall;
            $color = is_array($wall) ? ($wall['color'] ?? null) : null;
            $result[$side] = ['enabled' => $enabled === true || $enabled === 1, 'color' => is_string($color) && preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? $color : null];
        }

        return $result;
    }

    /** @return array<array-key,mixed> */
    public static function fields(Shelf $shelf): array
    {
        $result = [];
        foreach (self::read($shelf) as $side => $wall) {
            $result['wall_'.$side] = $wall['enabled'];
            $result['wall_'.$side.'_color'] = $wall['color'];
        }

        return $result;
    }

    /** @return array<string,mixed> */
    public static function rules(): array
    {
        $result = [];
        foreach (self::SIDES as $side) {
            $result['wall_'.$side] = ['sometimes', 'boolean'];
            $result['wall_'.$side.'_color'] = ['sometimes', 'nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'];
        }

        return $result;
    }

    /** @param array<string,mixed> $data */
    public static function apply(Shelf $shelf, array $data): void
    {
        $walls = self::read($shelf);
        $changed = false;
        foreach (self::SIDES as $side) {
            if (array_key_exists('wall_'.$side, $data)) {
                $walls[$side]['enabled'] = (bool) $data['wall_'.$side];
                $changed = true;
            }
            if (array_key_exists('wall_'.$side.'_color', $data)) {
                $walls[$side]['color'] = $data['wall_'.$side.'_color'];
                $changed = true;
            }
        }
        if ($changed) {
            $shelf->setExtraKey('layout_walls', $walls);
        }
    }
}
