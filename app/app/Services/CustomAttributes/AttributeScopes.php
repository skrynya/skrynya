<?php

namespace App\Services\CustomAttributes;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class AttributeScopes
{
    public const RELATIONS = [
        'category_ids' => [Category::class, 'categories', PermissionNames::CATEGORIES_VIEW],
        'tag_ids' => [Tag::class, 'tags', PermissionNames::TAGS_VIEW],
        'item_type_ids' => [ItemType::class, 'applicableItemTypes', PermissionNames::ITEM_TYPES_VIEW],
    ];

    /** @return array<array-key,mixed> */
    public static function authorized(PermissionSet $permissions): array
    {
        return array_filter(self::RELATIONS, fn ($relation) => $permissions->allows($relation[2]));
    }

    /** @return array<string,array<int,array{value:int,label:string,disabled:bool,icon:string|null}>> */
    public static function options(Organization $org, PermissionSet $permissions): array
    {
        $result = [];
        foreach (self::authorized($permissions) as $field => [$model]) {
            $result[$field] = $model::query()->forOrganization($org)->orderBy('name')->orderBy('id')
                ->get(['id', 'name', 'icon', 'translations'])
                ->map(fn ($row) => ['value' => $row->id, 'label' => $row->translated_name, 'disabled' => false, 'icon' => $row->icon])->all();
        }

        return $result;
    }

    /**
     * @param  array<string,mixed>  $data
     * @return array<array-key,mixed>
     */
    public static function prepare(CustomAttribute $attribute, Organization $org, PermissionSet $permissions, array $data): array
    {
        $associations = [];
        foreach (self::RELATIONS as $field => [$model, $relation, $permission]) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            abort_unless($permissions->allows($permission), 403);
            $ids = array_map('intval', $data[$field]);
            $rows = $model::query()->forOrganization($org)->whereKey($ids)->orderBy('id')->lockForUpdate()
                ->get($field === 'item_type_ids' ? ['id', 'code'] : ['id']);
            if (count($ids) !== $rows->count()) {
                throw ValidationException::withMessages([$field => __('custom_attribute.invalid_scope')]);
            }

            $associations[$relation] = $rows->modelKeys();
            if ($field === 'item_type_ids') {
                $attribute->item_types = array_values($rows->pluck('code')->map(fn ($code): string => (string) $code)->all()) ?: null;
            }
        }

        return $associations;
    }

    /** @param array<array-key,mixed> $associations */
    public static function sync(CustomAttribute $attribute, array $associations): void
    {
        foreach ($associations as $relation => $ids) {
            $attribute->{$relation}()->syncWithPivotValues($ids, ['organization_id' => $attribute->organization_id]);
        }
    }

    /** @return array<array-key,mixed> */
    public static function ids(CustomAttribute $attribute): array
    {
        $result = [];
        foreach (self::RELATIONS as $field => [, $relation]) {
            if ($attribute->relationLoaded($relation)) {
                $result[$field] = $attribute->getRelation($relation)->modelKeys();
            }
        }

        return $result;
    }
}
