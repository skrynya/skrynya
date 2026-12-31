<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Storage\Equipment;

final class ItemEquipmentLocations
{
    /** @return array<array-key,mixed> */
    public static function read(Item $item, PermissionSet $permissions): array
    {
        if (! $permissions->allows(PermissionNames::EQUIPMENTS_VIEW)) {
            return [];
        }
        $rows = $item->storageEquipments()->where('equipments.organization_id', $item->organization_id)->wherePivot('organization_id', $item->organization_id)->get()->map(fn (Equipment $equipment) => [
            'id' => $equipment->id, 'name' => $equipment->translated_friendly_name, 'placementId' => $equipment->getRelation('pivot')->getKey(),
            'quantity' => (string) $equipment->getRelation('pivot')->getAttribute('quantity'),
            'bundleInstanceId' => $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW) ? $equipment->getRelation('pivot')->getAttribute('bundle_instance_id') : null,
            'href' => route('equipments.show', ['organization' => $item->organization_id, 'equipment' => $equipment->id, 'section' => 'layout', 'surface' => 'equipment'], absolute: false),
        ])->all();
        if ($permissions->allows(PermissionNames::SHELFS_VIEW)) {
            foreach ($item->storageShelfs()->where('shelfs.organization_id', $item->organization_id)->wherePivot('organization_id', $item->organization_id)->with('equipmentSection.equipment')->get() as $shelf) {
                $equipment = $shelf->equipmentSection?->equipment;
                if ($equipment === null || $equipment->organization_id !== $item->organization_id) {
                    continue;
                }
                $rows[] = ['id' => $shelf->id, 'name' => $equipment->translated_friendly_name.' · '.$shelf->translated_name, 'placementId' => $shelf->getRelation('pivot')->getKey(),
                    'quantity' => (string) $shelf->getRelation('pivot')->getAttribute('quantity'),
                    'bundleInstanceId' => $permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW) ? $shelf->getRelation('pivot')->getAttribute('bundle_instance_id') : null,
                    'href' => route('equipments.shelves.show', ['organization' => $item->organization_id, 'equipment' => $equipment->id, 'shelf' => $shelf->id, 'section' => 'contents'], absolute: false)];
            }
        }

        return $rows;
    }
}
