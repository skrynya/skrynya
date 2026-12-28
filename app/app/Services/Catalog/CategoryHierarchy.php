<?php

namespace App\Services\Catalog;

use App\Models\Items\Category;
use App\Services\Inventory\RootedHierarchy;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class CategoryHierarchy
{
    /** Call inside the write transaction, after locking the organization row. */
    public static function parent(Category $category, Organization $org, ?int $parentId): ?Category
    {
        if ($parentId === null) {
            return null;
        }

        $organizationId = $category->getAttribute('organization_id');
        if (($organizationId !== null && (int) $organizationId !== (int) $org->getKey()) || $parentId === $category->getKey()) {
            throw ValidationException::withMessages(['parent_id' => __('catalog.invalid_parent')]);
        }

        $parent = RootedHierarchy::query(
            Category::query()->forOrganization($org),
            'parent_id',
            $parentId,
            $category->getKey(),
        )->first();

        return $parent ?? throw ValidationException::withMessages(['parent_id' => __('catalog.invalid_parent')]);
    }

    /** @return list<array{value: int, label: string, icon: string, disabled: bool}> */
    public static function options(Organization $org): array
    {
        $children = Category::query()->forOrganization($org)->orderByTranslation('name')->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'translations', 'icon'])
            ->groupBy(fn (Category $category) => $category->parent_id ?? 0);

        // Traverse only rooted branches; no lazy relation loads and no recursion limit.
        $options = [];
        $stack = array_map(fn (Category $root) => [$root, ''], $children->get(0, collect())->reverse()->values()->all());
        while ($stack !== []) {
            [$category, $prefix] = array_pop($stack);
            $label = $prefix.$category->translated_name;
            $options[] = ['value' => $category->id, 'label' => $label, 'icon' => $category->icon, 'disabled' => false];
            foreach ($children->get($category->id, collect())->reverse() as $child) {
                $stack[] = [$child, $label.' › '];
            }
        }

        return $options;
    }
}
