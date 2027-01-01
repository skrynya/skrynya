<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionSet;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class CatalogAssociations
{
    /** @return array<string, array{class-string<Brand|Category|CustomAttribute|Tag>, string, string, ?string}> */
    public static function visible(CatalogKind $kind, PermissionSet $permissions, bool $write = false): array
    {
        return array_filter($kind->associations(), fn ($relation) => $permissions->allows($relation[2]) && (! $write || $relation[3] === null || $permissions->allows($relation[3])));
    }

    /** @return list<string> Eloquent eager-load projections for authorized associations. */
    public static function eagerLoads(CatalogKind $kind, PermissionSet $permissions, bool $write = false): array
    {
        return array_map(fn (string $relation) => $relation.':id', array_column(self::visible($kind, $permissions, $write), 1));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, list<int>>
     */
    public static function prepare(CatalogKind $kind, Organization $org, PermissionSet $permissions, array $input): array
    {
        $associations = [];
        foreach ($kind->associations() as $field => [$model, $relation, $view, $edit]) {
            if (! array_key_exists($field, $input)) {
                continue;
            }
            abort_unless($permissions->allows($view) && ($edit === null || $permissions->allows($edit)), 403);
            $ids = array_map('intval', $input[$field]);
            $keys = array_values($model::query()->forOrganization($org)->whereKey($ids)->orderBy('id')->lockForUpdate()->pluck('id')->map(fn ($id) => (int) $id)->all());
            if (count($keys) !== count($ids)) {
                throw ValidationException::withMessages([$field => __('catalog.invalid_association')]);
            }
            $associations[$relation] = $keys;
        }

        return $associations;
    }

    /** @param array<string, list<int>> $associations */
    public static function sync(Brand|Category|Tag|ItemType|ContainerType|EquipmentType $row, array $associations): void
    {
        foreach ($associations as $relation => $ids) {
            $row->{$relation}()->syncWithPivotValues($ids, ['organization_id' => $row->organization_id]);
        }
    }

    /** @return array<string, mixed> */
    public static function ids(CatalogKind $kind, Model $row): array
    {
        $result = [];
        foreach ($kind->associations() as $field => [, $relation]) {
            if ($row->relationLoaded($relation)) {
                $result[$field] = $row->getRelation($relation)->modelKeys();
            }
        }

        return $result;
    }
}
