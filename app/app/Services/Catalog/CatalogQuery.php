<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Models\Items\Brand;
use App\Models\Items\Category;
use App\Models\Items\ItemType;
use App\Models\Items\Tag;
use App\Models\Storage\ContainerType;
use App\Models\Storage\EquipmentType;
use App\Services\Search\DirectorySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class CatalogQuery
{
    public const array SORTS = DirectorySort::NAME_DATE;

    public const string ROOT_PARENT = 'root';

    private const array BASE_RULES = [
        'search' => ['nullable', 'string', 'max:100'],
        'usage' => ['nullable', 'in:used,unused'],
    ];

    private const array COLOR_RULES = ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'];

    private const array PRESENCE_RULES = ['nullable', 'in:yes,no'];

    private const array PARENT_RULES = ['nullable', 'string', 'regex:/^('.self::ROOT_PARENT.'|[0-9]+)$/D'];

    /** @return array<string, mixed> */
    public static function filters(Request $request, CatalogKind $kind, Organization $org, PermissionSet $permissions): array
    {
        $rules = [...CatalogTypeFields::filterRules($kind), ...self::BASE_RULES, 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)]];
        if ($kind->hasColor()) {
            $rules['color'] = self::COLOR_RULES;
            $rules['color_family'] = ['nullable', Rule::enum(CatalogColorFamily::class)];
        }
        if ($kind === CatalogKind::Categories) {
            $rules['children'] = self::PRESENCE_RULES;
            $rules['parent'] = [...self::PARENT_RULES, Rule::when($request->input('parent') !== self::ROOT_PARENT, [new ShortflakeId])];
        }
        foreach (array_keys($kind->associations()) as $field) {
            $rules[str_replace('_ids', '_id', $field)] = ['nullable', new ShortflakeId];
            $rules[str_replace('_ids', '_presence', $field)] = self::PRESENCE_RULES;
        }
        $filters = [...array_fill_keys(array_keys($rules), null), ...$request->validate($rules)];
        $filters['search'] = trim($filters['search'] ?? '');
        $filters['sort'] ??= DirectorySort::NameAsc->value;

        abort_if($filters['usage'] !== null && ! $permissions->allows($kind->usagePermission()), 403);

        if ($kind->hasColor() && $filters['color'] !== null) {
            $filters['color'] = strtolower($filters['color']);
        }
        if ($kind === CatalogKind::Categories && $filters['parent'] !== null && $filters['parent'] !== self::ROOT_PARENT) {
            $parentId = (int) $filters['parent'];
            abort_unless(Category::query()->forOrganization($org)->whereKey($parentId)->exists(), 404);
            $filters['parent'] = (string) $parentId;
        }
        foreach ($kind->associations() as $field => [$model, , $permission]) {
            $key = str_replace('_ids', '_id', $field);
            $presence = str_replace('_ids', '_presence', $field);
            abort_if(($filters[$presence] !== null || $filters[$key] !== null) && ! $permissions->allows($permission), 403);
            if ($filters[$key] !== null) {
                $filters[$key] = (int) $filters[$key];
                abort_unless($model::query()->forOrganization($org)->whereKey($filters[$key])->exists(), 404);
            }
        }

        return $filters;
    }

    /** @return Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType> */
    public static function scoped(CatalogKind $kind, Organization $org): Builder
    {
        /** @var Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType> $query */
        $query = $kind->model()::query()->forOrganization($org);

        return $query;
    }

    /**
     * Build a fresh scoped query, excluding only the facet being counted.
     *
     * @param  array<string, mixed>  $filters
     * @return Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType>
     */
    public static function matching(CatalogKind $kind, Organization $org, array $filters, ?string $except = null): Builder
    {
        if ($except !== null) {
            $filters[$except] = null;
        }
        if ($except === 'color_family') {
            $filters['color'] = null;
        }

        $query = DirectorySearch::apply(self::scoped($kind, $org), $filters['search'], $org->id)
            ->when($filters['usage'], fn (Builder $q, string $usage) => $usage === 'used' ? $q->has($kind->usageRelation()) : $q->doesntHave($kind->usageRelation()));

        CatalogTypeFields::filter($query, $kind, $filters);
        if ($kind->hasColor()) {
            $query->when($filters['color'], fn (Builder $q, string $color) => $q->whereLike('color', $color))
                ->when($filters['color_family'], fn (Builder $q, string $family) => $q->whereRaw(CatalogColorExpression::forKind($kind).' = ?', [$family]));
        }
        if ($kind === CatalogKind::Categories) {
            $query->when($filters['children'], fn (Builder $q, string $children) => $children === 'yes' ? $q->has('children') : $q->doesntHave('children'))
                ->when($filters['parent'], fn (Builder $q, string $parent) => $parent === self::ROOT_PARENT ? $q->whereNull('parent_id') : $q->where('parent_id', (int) $parent));
        }
        foreach ($kind->associations() as $field => [, $relation]) {
            $key = str_replace('_ids', '_id', $field);
            $presence = str_replace('_ids', '_presence', $field);
            $query->when($filters[$presence], fn (Builder $q, string $value) => $value === 'yes' ? $q->has($relation) : $q->doesntHave($relation))
                ->when($filters[$key], fn (Builder $q, int $id) => $q->whereHas($relation, fn ($related) => $related->whereKey($id)));
        }

        return $query;
    }

    /**
     * @param  Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType>  $query
     * @return Builder<Brand|Category|Tag|ItemType|ContainerType|EquipmentType>
     */
    public static function order(Builder $query, string $sort): Builder
    {
        match ($sort) {
            DirectorySort::Newest->value => $query->latest(),
            DirectorySort::Oldest->value => $query->oldest(),
            DirectorySort::NameDesc->value => $query->orderByTranslation('name', DirectorySort::NameDesc->direction()),
            default => $query->orderByTranslation('name', DirectorySort::NameAsc->direction()),
        };

        return $query->orderBy('id');
    }
}
