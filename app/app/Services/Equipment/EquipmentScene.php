<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentSection;
use App\Models\Storage\Shelf;
use App\Services\Measurements\DimensionFields;
use App\Services\Spatial\SpatialContents;
use App\Services\Spatial\SpatialDimensions;
use App\Services\Spatial\SpatialPoseWriter;
use Illuminate\Database\Eloquent\Collection;

final readonly class EquipmentScene
{
    public function __construct(private SpatialContents $contents) {}

    /** @return array<array-key,mixed> */
    public function read(Equipment $equipment, PermissionSet $permissions, bool $withContents, bool $api = false, ?int $focusShelf = null): array
    {
        $sections = [];
        if ($permissions->allows(PermissionNames::SHELFS_VIEW)) {
            $rows = $equipment->equipmentSections()->where('organization_id', $equipment->organization_id)
                ->with(['shelfs' => fn ($q) => $q->where('organization_id', $equipment->organization_id)
                    ->when(! $api && ! $withContents, fn ($q) => $q->withCount(ShelfContents::countRelations($equipment->organization_id, $permissions)))])->get();
            $contents = $withContents ? $this->contents->readMany(new Collection($rows->flatMap(fn ($section) => $section->shelfs)->when($focusShelf !== null, fn ($shelves) => $shelves->where('id', $focusShelf))->values()->all()), $permissions, $api) : [];
            foreach ($rows as $section) {
                $sections[] = $this->section($section, $contents, $api);
            }
        }
        // Legacy named sections have a physical left-to-right order, not alphabetic order.
        usort($sections, fn ($a, $b) => self::rank($a['code']) <=> self::rank($b['code']) ?: strnatcasecmp($a['code'], $b['code']));

        return [
            'epoch' => SpatialPoseWriter::epoch(), 'dimension' => SpatialDimensions::read($equipment->dimension),
            'thickness' => SpatialDimensions::thickness($equipment->thickness), 'order' => $equipment->order_type->value,
            'hasBackWall' => ! in_array($equipment->type, ['rack', 'shelving_unit'], true),
            'wallColor' => CabinetAppearance::wallColor($equipment),
            'sections' => $sections, 'objects' => $withContents && $focusShelf === null ? ($this->contents->readMany(new Collection([$equipment]), $permissions, $api)[$equipment->id] ?? []) : [],
        ];
    }

    private static function rank(string $code): int
    {
        return match ($code) {
            'left' => 0, 'center' => 1, 'right' => 2, default => 3
        };
    }

    /**
     * @param  array<array-key,mixed>  $contents
     * @return array<array-key,mixed>
     */
    private function section(EquipmentSection $row, array $contents, bool $api): array
    {
        return [
            'id' => $row->id, 'code' => $row->section, 'name' => $row->translated_friendly_name,
            'dimension' => SpatialDimensions::read($row->dimension), 'thickness' => SpatialDimensions::thickness($row->thickness),
            ...($api ? [] : ['edit' => ['section' => $row->section, 'friendly_name' => $row->friendly_name, 'dimension' => DimensionFields::values($row->dimension), 'thickness_mm' => SpatialDimensions::thickness($row->thickness)]]),
            'shelves' => $row->shelfs->map(fn (Shelf $shelf) => $this->shelf($shelf->setRelation('equipmentSection', $row), $contents[$shelf->id] ?? [], $api))->all(),
        ];
    }

    /** @return array<array-key,mixed> */
    public function readShelf(Shelf $shelf, PermissionSet $permissions, bool $api = false, bool $withContents = true): array
    {
        $contents = $withContents ? $this->contents->readMany(new Collection([$shelf]), $permissions, $api) : [];

        return $this->shelf($shelf, $contents[$shelf->id] ?? [], $api);
    }

    /**
     * @param  array<array-key,array<string,mixed>>  $objects
     * @return array<array-key,mixed>
     */
    private function shelf(Shelf $shelf, array $objects, bool $api): array
    {
        return [
            'id' => $shelf->id, 'name' => $shelf->translated_name, 'order' => $shelf->order_position,
            'dimension' => SpatialDimensions::read($shelf->dimension), 'thickness' => SpatialDimensions::thickness($shelf->thickness), 'walls' => ShelfWalls::read($shelf),
            ...($api ? [] : ['edit' => ['order_position' => $shelf->order_position, 'dimension' => DimensionFields::values($shelf->dimension), 'thickness_mm' => SpatialDimensions::thickness($shelf->thickness), ...ShelfWalls::fields($shelf)]]),
            'objects' => $objects,
            ...($api ? [] : [
                'itemsCount' => $shelf->getAttribute('items_count') === null ? null : (int) $shelf->getAttribute('items_count'),
                'containersCount' => $shelf->getAttribute('containers_count') === null ? null : (int) $shelf->getAttribute('containers_count'),
            ]),
        ];
    }
}
