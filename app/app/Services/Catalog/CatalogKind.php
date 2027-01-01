<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionNames;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;

enum CatalogKind: string
{
    case Brands = 'brands';
    case Categories = 'categories';
    case Tags = 'tags';
    case ItemTypes = 'item-types';
    case ContainerTypes = 'container-types';
    case EquipmentTypes = 'equipment-types';

    /** @return class-string<Brand|Category|Tag|ItemType|ContainerType|EquipmentType> */
    public function model(): string
    {
        return match ($this) {
            self::Brands => Brand::class,
            self::Categories => Category::class,
            self::Tags => Tag::class,
            self::ItemTypes => ItemType::class,
            self::ContainerTypes => ContainerType::class,
            self::EquipmentTypes => EquipmentType::class,
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Brands => 'brand',
            self::Categories => 'category',
            self::Tags => 'tag',
            self::ItemTypes => 'item_type',
            self::ContainerTypes => 'container_type',
            self::EquipmentTypes => 'equipment_type',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Brands => 'award',
            self::Categories => 'folder',
            self::Tags => 'tag',
            self::ItemTypes => 'package',
            self::ContainerTypes => 'box',
            self::EquipmentTypes => 'archive',
        };
    }

    public function domain(): string
    {
        return str_replace('-', '_', $this->value);
    }

    public function isType(): bool
    {
        return in_array($this, [self::ItemTypes, self::ContainerTypes, self::EquipmentTypes], true);
    }

    public function usageRelation(): string
    {
        return match ($this) {
            self::ContainerTypes => 'containers',
            self::EquipmentTypes => 'equipments',
            default => 'items',
        };
    }

    public function usagePermission(): string
    {
        return match ($this) {
            self::ContainerTypes => PermissionNames::CONTAINERS_VIEW,
            self::EquipmentTypes => PermissionNames::EQUIPMENTS_VIEW,
            default => PermissionNames::ITEMS_VIEW,
        };
    }

    public function avatarColorMode(): string
    {
        return $this === self::Brands ? 'icon' : 'fill';
    }

    public function hasImage(): bool
    {
        return in_array($this, [self::Brands, self::Categories], true);
    }

    public function hasColor(): bool
    {
        return $this !== self::Categories;
    }

    /** @return array<string, array{class-string<Brand|Category|CustomAttribute|Tag>, string, string, ?string}> */
    public function associations(): array
    {
        return match ($this) {
            self::Brands => ['category_ids' => [Category::class, 'categories', PermissionNames::CATEGORIES_VIEW, null]],
            self::Categories => [
                'brand_ids' => [Brand::class, 'brands', PermissionNames::BRANDS_VIEW, null],
                'custom_attribute_ids' => [CustomAttribute::class, 'customAttributes', PermissionNames::CUSTOM_ATTRIBUTES_VIEW, PermissionNames::CUSTOM_ATTRIBUTES_EDIT],
            ],
            self::Tags, self::ItemTypes => ['custom_attribute_ids' => [CustomAttribute::class, 'customAttributes', PermissionNames::CUSTOM_ATTRIBUTES_VIEW, PermissionNames::CUSTOM_ATTRIBUTES_EDIT]],
            self::ContainerTypes, self::EquipmentTypes => [],
        };
    }
}
