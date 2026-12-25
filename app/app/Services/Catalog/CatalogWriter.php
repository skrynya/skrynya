<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionSet;
use App\Models\Items\Category;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Throwable;

final readonly class CatalogWriter
{
    public function __construct(private CatalogFields $fields, private InventoryMedia $media, private CategoryHierarchy $hierarchy) {}

    public function save(CatalogKind $kind, Organization $org, PermissionSet $permissions, array $input, ?int $id = null): Model
    {
        $changes = new InventoryMediaChanges($this->media);
        try {
            $row = DB::transaction(function () use ($kind, $org, $permissions, $input, $id, $changes): Model {
                // Serialize graph and reciprocal association updates per organization.
                $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
                $model = $kind->model();
                $row = $id === null ? (new $model)->organization()->associate($org) : $model::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                $data = $this->fields->validate($kind, $org, $row, $input);
                $associations = CatalogAssociations::prepare($kind, $org, $permissions, $data);
                $row->fill(Arr::only($data, array_diff($row->getFillable(), ['image', 'translations', 'extra', 'parent_id'])));
                if ($row instanceof Category && array_key_exists('parent_id', $data)) {
                    $row->parent()->associate($this->hierarchy->parent($row, $org, isset($data['parent_id']) ? (int) $data['parent_id'] : null));
                }
                $row->mergeTranslations($data['translations'] ?? []);
                $row->save();
                if ($kind->hasImage() && array_key_exists('image', $data) && $data['image'] !== 'keep') {
                    $changes->apply($row, $data);
                    if ($row->isDirty()) {
                        $row->save();
                    }
                }
                CatalogAssociations::sync($row, $associations);

                return $row;
            });
        } catch (Throwable $error) {
            $changes->rollback();
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['name' => __('validation.unique', ['attribute' => __('catalog.fields.name')])]);
            }
            throw $error;
        }
        $changes->commit();

        return $row;
    }

    public function delete(CatalogKind $kind, Organization $org, int $id): void
    {
        $row = DB::transaction(function () use ($kind, $org, $id): Model {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = $kind->model()::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            if ($row->isInUse()) {
                throw ValidationException::withMessages(['name' => __('catalog.'.$kind->singular().'.delete_notice')]);
            }
            $row->delete();

            return $row;
        });
        if ($kind->hasImage()) {
            $this->media->removeAll($row);
        }
    }
}
