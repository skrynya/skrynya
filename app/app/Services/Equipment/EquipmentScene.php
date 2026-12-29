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

    public function read(Equipment $equipment, PermissionSet $permissions, bool $withContents): array
    {
        $sections = [];
        if ($permissions->allows(PermissionNames::SHELFS_VIEW)) {
            $rows = $equipment->equipmentSections()->where('organization_id', $equipment->organization_id)
                ->with(['shelfs' => fn ($q) => $q->where('organization_id', $equipment->organization_id)])->get();
            $contents = $withContents ? $this->contents->readMany(new Collection($rows->flatMap(fn ($section) => $section->shelfs)->all()), $permissions) : [];
            foreach ($rows as $section) {
                $sections[] = $this->section($section, $contents);
            }
        }
        // Legacy named sections have a physical left-to-right order, not alphabetic order.
        usort($sections, fn ($a, $b) => self::rank($a['code']) <=> self::rank($b['code']) ?: strnatcasecmp($a['code'], $b['code']));

        return [
            'epoch' => SpatialPoseWriter::epoch(), 'dimension' => SpatialDimensions::read($equipment->dimension),
            'thickness' => SpatialDimensions::thickness($equipment->thickness), 'order' => $equipment->order_type->value,
            'hasBackWall' => ! in_array($equipment->type, ['rack', 'shelving_unit'], true),
            'wallColor' => CabinetAppearance::wallColor($equipment),
            'sections' => $sections, 'objects' => $withContents ? ($this->contents->readMany(new Collection([$equipment]), $permissions)[$equipment->id] ?? []) : [],
        ];
    }

    private static function rank(string $code): int
    {
        return match ($code) {
            'left' => 0, 'center' => 1, 'right' => 2, default => 3
        };
    }

    private function section(EquipmentSection $row, array $contents): array
    {
        return [
            'id' => $row->id, 'code' => $row->section, 'name' => $row->translated_friendly_name,
            'dimension' => SpatialDimensions::read($row->dimension), 'thickness' => SpatialDimensions::thickness($row->thickness),
            'edit' => ['section' => $row->section, 'friendly_name' => $row->friendly_name, 'dimension' => DimensionFields::values($row->dimension), 'thickness_mm' => SpatialDimensions::thickness($row->thickness)],
            'shelves' => $row->shelfs->map(fn (Shelf $shelf) => [
                'id' => $shelf->id, 'name' => $shelf->translated_name, 'order' => $shelf->order_position,
                'dimension' => SpatialDimensions::read($shelf->dimension), 'thickness' => SpatialDimensions::thickness($shelf->thickness), 'walls' => ShelfWalls::read($shelf),
                'edit' => ['order_position' => $shelf->order_position, 'dimension' => DimensionFields::values($shelf->dimension), 'thickness_mm' => SpatialDimensions::thickness($shelf->thickness), ...ShelfWalls::fields($shelf)],
                'objects' => $contents[$shelf->id] ?? [],
            ])->all(),
        ];
    }
}
