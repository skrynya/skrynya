<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\General\UnitOfMeasurement;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\Item;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\LocalizationData\Models\Country;
use Skrynya\Laravel\LocalizationData\Models\Currency;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemReferences
{
    public const FIELDS = [
        'brand_id' => [Brand::class, 'brand', PermissionNames::BRANDS_VIEW, false, 'bookmark'],
        'item_type_id' => [ItemType::class, 'itemType', PermissionNames::ITEM_TYPES_VIEW, false, 'layers'],
        'country_id' => [Country::class, 'country', null, false, 'globe'],
        'unit_of_measurement_id' => [UnitOfMeasurement::class, 'unitOfMeasurement', null, false, 'ruler'],
        'category_ids' => [Category::class, 'categories', PermissionNames::CATEGORIES_VIEW, true, 'folder'],
        'tag_ids' => [Tag::class, 'tags', PermissionNames::TAGS_VIEW, true, 'tag'],
    ];

    /**
     * @return array<string, mixed>
     */
    public static function visible(PermissionSet $permissions): array
    {
        return array_filter(self::FIELDS, fn ($entry) => $entry[2] === null || $permissions->allows($entry[2]));
    }

    /**
     * @return Builder<Brand>|Builder<Category>|Builder<Tag>|Builder<ItemType>|Builder<Country>|Builder<UnitOfMeasurement>
     */
    public static function query(string $field, Organization $org): Builder
    {
        [$model, , $permission] = self::FIELDS[$field];

        return $model::query()->when($permission !== null, fn ($q) => $q->where('organization_id', $org->id));
    }

    /**
     * @return array<string, mixed>
     */
    public static function options(Organization $org, PermissionSet $permissions): array
    {
        $choices = [];
        foreach (self::visible($permissions) as $field => [, , , , $icon]) {
            if ($field === 'brand_id') {
                $media = app(InventoryMedia::class);
                $choices[$field] = Brand::query()->forOrganization($org)->orderByTranslation('name')->orderBy('id')
                    ->get(['id', 'organization_id', 'name', 'translations', 'icon', 'color', 'image'])
                    ->map(fn (Brand $brand) => [
                        'value' => $brand->id, 'label' => $brand->translated_name, 'icon' => $brand->icon ?: $icon, 'disabled' => false,
                        'image' => $media->url($brand, 'image'), 'color' => $brand->color, 'colorMode' => 'icon',
                    ])->all();

                continue;
            }
            if ($field === 'item_type_id') {
                $choices[$field] = ItemType::query()->forOrganization($org)->orderByTranslation('name')->orderBy('id')->get()->map(fn (ItemType $row) => [
                    'value' => $row->id, 'label' => $row->translated_name, 'icon' => $row->icon,
                    'disabled' => ! $row->is_active || $row->requires_parent, 'supportsBundle' => $row->supports_bundle_components,
                    'requiresSerial' => $row->requires_serial_number, 'allowsFractionalQuantity' => $row->allows_fractional_quantity, 'code' => $row->code,
                ])->all();

                continue;
            }
            if ($field === 'country_id') {
                $choices[$field] = self::countryOptions();

                continue;
            }
            if ($field === 'unit_of_measurement_id') {
                $choices[$field] = UnitOfMeasurement::query()->orderByTranslation('name')->orderBy('id')->get()->map(fn (UnitOfMeasurement $row) => [
                    'value' => $row->id, 'label' => $row->translated_name, 'icon' => $row->icon ?: $icon,
                    'allowsFractionalQuantity' => $row->allowsFractionalQuantity(), 'disabled' => false,
                ])->all();

                continue;
            }
            $choices[$field] = self::query($field, $org)->orderByTranslation('name')->orderBy('id')->get()->map(fn ($row) => [
                'value' => $row->id, 'label' => $row->translated_name, 'icon' => $row->icon ?: $icon, 'disabled' => false,
            ])->all();
        }

        if (isset($choices['brand_id'], $choices['category_ids']) && ($permissions->allows(PermissionNames::ITEMS_CREATE) || $permissions->allows(PermissionNames::ITEMS_EDIT))) {
            $choices['brandAvailability'] = (object) ItemBrandAvailability::byCategory($org);
        }

        return $choices;
    }

    /** @return list<array{value:int,label:string,icon:string,flag:string,disabled:bool}> */
    public static function countryOptions(): array
    {
        return array_values(Country::query()->orderByTranslation('name')->orderBy('id')->get(['id', 'code', 'name', 'translations'])->map(fn (Country $row) => [
            'value' => $row->id, 'label' => $row->translated_name, 'icon' => 'globe', 'flag' => $row->code, 'disabled' => false,
        ])->all());
    }

    /** @return list<array{value:string,label:string,disabled:bool}> */
    public static function currencyOptions(): array
    {
        return array_values(Currency::query()->orderByTranslation('name')->orderBy('id')->get(['code', 'name', 'translations'])->map(fn (Currency $row) => [
            'value' => $row->code, 'label' => $row->translated_name.' ('.$row->code.')', 'disabled' => false,
        ])->all());
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function prepare(Organization $org, PermissionSet $permissions, array $data): array
    {
        $relations = [];
        foreach (self::FIELDS as $field => [, $relation, $permission, $many]) {
            if (! array_key_exists($field, $data)) {
                continue;
            }
            abort_unless($permission === null || $permissions->allows($permission), 403);
            $ids = $many ? array_map('intval', $data[$field]) : ($data[$field] === null ? [] : [(int) $data[$field]]);
            $found = self::query($field, $org)->whereKey($ids)->orderBy('id')->pluck('id')->all();
            if (count($ids) !== count($found)) {
                throw ValidationException::withMessages([$field => __('item.invalid_reference')]);
            }
            if ($many) {
                $relations[$relation] = $ids;
            }
        }

        return $relations;
    }

    /**
     * @return array<string, mixed>
     */
    public static function ids(Item $item): array
    {
        $values = [];
        foreach (self::FIELDS as $field => [, $relation, , $many]) {
            if ($many && $item->relationLoaded($relation)) {
                $values[$field] = $item->getRelation($relation)->modelKeys();
            }
        }

        return $values;
    }
}
