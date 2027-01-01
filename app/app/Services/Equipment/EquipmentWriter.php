<?php

namespace App\Services\Equipment;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Relations\InventoryMorphs;
use App\Models\Storage\Equipment;
use App\Models\Storage\EquipmentType;
use App\Services\Containers\ContainerParents;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Measurements\Thickness;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class EquipmentWriter
{
    public function __construct(private EquipmentFields $fields, private InventoryMedia $media) {}

    /** @param array<string,mixed> $input */
    public function save(Organization $org, PermissionSet $permissions, array $input, ?int $id = null): Equipment
    {
        $changes = new InventoryMediaChanges($this->media);

        return $changes->transaction(function () use ($org, $permissions, $input, $id, $changes): Equipment {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = $id === null ? new Equipment : EquipmentAccess::find($org, $id, true);
            $row->organization_id = $org->id;
            if ($row->exists) {
                $input = ['friendly_name' => $row->friendly_name, 'code' => $row->code, 'order_type' => $row->order_type->value, ...$input];
            }
            $data = Validator::make($input, $this->fields->rules($row, $org))->validate();
            if (isset($data['equipment_type_id'])) {
                abort_unless($permissions->allows(PermissionNames::EQUIPMENT_TYPES_VIEW), 403);
                $type = EquipmentType::query()->forOrganization($org)->find((int) $data['equipment_type_id']);
                if (! $type || (! $type->is_active && $row->equipment_type_id !== $type->id)) {
                    throw ValidationException::withMessages(['equipment_type_id' => __('inventory.invalid_location')]);
                }
                $row->equipmentType()->associate($type);
                $row->type = $type->code;
            }
            if (isset($data['parent'])) {
                [$kind, $parentId] = explode(':', $data['parent'], 2);
                Validator::make(['parent' => $parentId], ['parent' => [new ShortflakeId]])->validate();
                abort_unless(ContainerParents::canViewType($kind, $permissions), 403);
                $parent = InventoryMorphs::MAP[$kind]::query()->forOrganization($org)->lockForUpdate()->find((int) $parentId);
                if (! $parent || $parent->getAttribute('is_active') === false) {
                    throw ValidationException::withMessages(['parent' => __('inventory.invalid_location')]);
                }
                if ($row->exists && ! ContainerParents::canViewType($row->parent_type, $permissions)) {
                    abort(403);
                }
                if ($row->exists && ($row->parent_type !== $kind || $row->parent_id !== $parent->id)) {
                    DB::table('layout_positions')->where('organization_id', $org->id)->where('equipment_id', $row->id)->delete();
                }
                $row->fill(['parent_type' => $kind, 'parent_id' => $parent->id]);
            }
            $row->fill(Arr::only($data, ['friendly_name', 'code', 'order_type', 'dimension']));
            if (isset($data['icon'])) {
                $row->icon = $data['icon'];
            }
            if (array_key_exists('thickness_mm', $data)) {
                $row->thickness = $data['thickness_mm'] === null ? null : new Thickness($data['thickness_mm'], 'mm');
            }
            $row->mergeTranslations($data['translations'] ?? []);
            $row->save();
            $changes->apply($row, $data);
            $row->save();

            return $row;
        });
    }

    public function delete(Organization $org, int $id): void
    {
        $row = DB::transaction(function () use ($org, $id): Equipment {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = EquipmentAccess::find($org, $id, true);
            if ($row->isInUse()) {
                throw ValidationException::withMessages(['equipment' => __('equipment.in_use')]);
            }
            $row->delete();

            return $row;
        });
        DB::afterCommit(fn () => $this->media->removeAll($row));
    }
}
