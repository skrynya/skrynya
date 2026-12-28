<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\Category;
use App\Models\Items\Item;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemBrandAvailability
{
    /** @return array<int, list<int>> */
    public static function byCategory(Organization $org): array
    {
        $categories = Category::query()->forOrganization($org)
            ->with(['brands' => fn ($query) => $query->where('brands.organization_id', $org->id)->select('brands.id')])
            ->get(['id', 'parent_id'])->keyBy('id');
        $result = [];
        foreach ($categories as $category) {
            $visited = $brands = [];
            $current = $category;
            // A selected category also inherits brands attached to each ancestor.
            // The visited set prevents malformed legacy cycles from looping forever.
            while ($current !== null && ! isset($visited[$current->id])) {
                $visited[$current->id] = true;
                foreach ($current->brands as $brand) {
                    $brands[$brand->id] = true;
                }
                $current = $current->parent_id === null ? null : $categories->get($current->parent_id);
            }
            $result[$category->id] = array_keys($brands);
        }

        return $result;
    }

    /**
     * Called in the item writer's transaction, after reference and ownership validation.
     * Existing incompatible legacy assignments are preserved on unrelated edits only.
     *
     * @param  list<int>  $categories
     */
    public static function validate(Organization $org, Item $item, PermissionSet $permissions, array $categories, bool $categoriesSubmitted): void
    {
        if ($item->brand_id === null) {
            return;
        }

        $brandChanged = ! $item->exists || $item->isDirty('brand_id');
        if (! $brandChanged) {
            if (! $categoriesSubmitted) {
                return;
            }
            $previous = $item->categories()->pluck('categories.id')->all();
            if (array_diff($categories, $previous) === [] && array_diff($previous, $categories) === []) {
                return;
            }
        } else {
            abort_unless($permissions->allows(PermissionNames::CATEGORIES_VIEW), 403);
        }

        $allowed = self::byCategory($org);
        foreach ($categories as $categoryId) {
            if (in_array((int) $item->brand_id, $allowed[$categoryId] ?? [], true)) {
                return;
            }
        }

        $canViewBrand = $permissions->allows(PermissionNames::BRANDS_VIEW);
        throw ValidationException::withMessages([
            $canViewBrand ? 'brand_id' : 'category_ids' => __($canViewBrand ? 'item.brand_category_incompatible' : 'item.category_brand_conflict'),
        ]);
    }
}
