<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionSet;
use App\Models\Contracts\InventoryMediaOwner;
use App\Models\Items\Category;
use App\Models\Items\ItemType;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class CatalogWriter
{
    public function __construct(private CatalogFields $fields, private InventoryMedia $media, private CategoryHierarchy $hierarchy) {}

    /** @param array<string,mixed> $input */
    public function save(CatalogKind $kind, Organization $org, PermissionSet $permissions, array $input, ?int $id = null): Model
    {
        $changes = new InventoryMediaChanges($this->media);
        try {
            return $changes->transaction(function () use ($kind, $org, $permissions, $input, $id, $changes): Model {
                // Serialize graph and reciprocal association updates per organization.
                $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
                $model = $kind->model();
                $row = $id === null ? (new $model)->organization()->associate($org) : $model::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                $data = $this->fields->validate($kind, $org, $row, $input);
                $associations = CatalogAssociations::prepare($kind, $org, $permissions, $data);
                $oldCode = $row instanceof ItemType ? $row->code ?? '' : '';
                $row->fill(Arr::only($data, array_diff($row->getFillable(), ['image', 'translations', 'extra', 'parent_id'])));
                if ($row instanceof Category && array_key_exists('parent_id', $data)) {
                    $row->parent()->associate($this->hierarchy->parent($row, $org, isset($data['parent_id']) ? (int) $data['parent_id'] : null));
                }
                if ($row instanceof ItemType || $row instanceof ContainerType || $row instanceof EquipmentType) {
                    CatalogTypeFields::apply($row, $data);
                    if ($row->exists && $row->isDirty('code') && ! ($row instanceof ItemType) && $row->isInUse()) {
                        throw ValidationException::withMessages(['code' => __('catalog.type_in_use')]);
                    }
                }
                $row->mergeTranslations($data['translations'] ?? []);
                $row->save();
                if ($kind->hasImage() && $row instanceof InventoryMediaOwner && array_key_exists('image', $data) && $data['image'] !== 'keep') {
                    $changes->apply($row, $data);
                    if ($row->isDirty()) {
                        $row->save();
                    }
                }
                if ($row instanceof ItemType) {
                    ItemTypeScopes::sync($row, $associations['customAttributes'] ?? null, $oldCode);
                } else {
                    CatalogAssociations::sync($row, $associations);
                }

                return $row;
            });
        } catch (UniqueConstraintViolationException $error) {
            throw ValidationException::withMessages(['name' => __('validation.unique', ['attribute' => __('catalog.fields.name')])]);
        }
    }

    public function delete(CatalogKind $kind, Organization $org, int $id): void
    {
        $row = DB::transaction(function () use ($kind, $org, $id): Model {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = $kind->model()::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            if ($row->isInUse() || ($row instanceof ItemType && ItemTypeScopes::inUse($row))) {
                throw ValidationException::withMessages(['name' => __('catalog.'.$kind->singular().'.delete_notice')]);
            }
            $row->delete();

            return $row;
        });
        if ($kind->hasImage() && $row instanceof InventoryMediaOwner) {
            $this->media->removeAll($row);
        }
    }
}
