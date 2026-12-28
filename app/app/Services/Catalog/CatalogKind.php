<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionNames;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Tag;

enum CatalogKind: string
{
    case Brands = 'brands';
    case Categories = 'categories';
    case Tags = 'tags';

    /** @return class-string<Brand|Category|Tag> */
    public function model(): string
    {
        return match ($this) {
            self::Brands => Brand::class,
            self::Categories => Category::class,
            self::Tags => Tag::class,
        };
    }

    public function singular(): string
    {
        return match ($this) {
            self::Brands => 'brand',
            self::Categories => 'category',
            self::Tags => 'tag',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Brands => 'award',
            self::Categories => 'folder',
            self::Tags => 'tag',
        };
    }

    public function avatarColorMode(): string
    {
        return $this === self::Brands ? 'icon' : 'fill';
    }

    public function hasImage(): bool
    {
        return $this !== self::Tags;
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
            self::Tags => ['custom_attribute_ids' => [CustomAttribute::class, 'customAttributes', PermissionNames::CUSTOM_ATTRIBUTES_VIEW, PermissionNames::CUSTOM_ATTRIBUTES_EDIT]],
        };
    }
}
