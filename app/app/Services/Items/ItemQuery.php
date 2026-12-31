<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Services\Items\Search\ItemSearchCandidates;
use App\Services\Items\Search\SearchKeyboardLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class ItemQuery
{
    public const array SORTS = [...DirectorySort::NAME_DATE, DirectorySort::QuantityAsc, DirectorySort::QuantityDesc];

    /**
     * @param  Collection<int, CustomAttribute>  $definitions
     * @return array<string, mixed>
     */
    public static function filters(Request $request, Organization $org, PermissionSet $permissions, ?Collection $definitions = null): array
    {
        $rules = ['search' => ['nullable', 'string', 'max:100'], 'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)], 'stock' => ['nullable', 'in:available,empty'], 'barcode' => ['nullable', 'in:yes,no']];
        foreach (ItemReferences::FIELDS as $field => [, , , $many]) {
            $key = $many ? str_replace('_ids', '_id', $field) : $field;
            $rules[$key] = ['nullable', new ShortflakeId];
        }
        $attributeInput = $request->query('attribute_filters');
        if ($attributeInput !== null) {
            $request->validate(['attribute_filters' => ['array']]);
            foreach ($attributeInput as $code => $value) {
                $request->query->set(ItemAttributeValues::PREFIX.$code, $value);
            }
        }
        $attributeKeys = array_filter(array_keys($request->query()), fn ($key) => str_starts_with((string) $key, ItemAttributeValues::PREFIX));
        if ($attributeKeys !== []) {
            abort_unless($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW), 403);
        }
        $definitions ??= $attributeKeys === [] ? new Collection : app(ItemAttributeValues::class)->definitions($org);
        $attributeRules = ItemAttributeFacets::rules($definitions);
        foreach ($attributeKeys as $key) {
            if (! isset($attributeRules[$key])) {
                throw ValidationException::withMessages([$key => __('item.invalid_attribute')]);
            }
        }
        $rules += $attributeRules;
        $data = $request->validate($rules);
        $filters = array_replace(array_fill_keys(array_keys($rules), null), $data);
        $filters['search'] = trim($data['search'] ?? '');
        $filters['sort'] = $data['sort'] ?? DirectorySort::Newest->value;
        foreach (ItemReferences::FIELDS as $field => [, , $permission, $many]) {
            $key = $many ? str_replace('_ids', '_id', $field) : $field;
            if (isset($filters[$key])) {
                abort_unless($permission === null || $permissions->allows($permission), 403);
                $filters[$key] = (int) $filters[$key];
                abort_unless(ItemReferences::query($field, $org)->whereKey($filters[$key])->exists(), 404);
            }
        }

        return $filters;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Item>
     */
    public static function matching(Organization $org, PermissionSet $permissions, array $filters, ?string $except = null): Builder
    {
        $query = Item::query()->forOrganization($org);
        foreach (ItemReferences::FIELDS as $field => [, $relation, , $many]) {
            $key = $many ? str_replace('_ids', '_id', $field) : $field;
            if ($key === $except || ! isset($filters[$key])) {
                continue;
            }
            $query->when($many, fn ($q) => $q->whereHas($relation, fn ($rel) => $rel->whereKey($filters[$key])), fn ($q) => $q->where($field, $filters[$key]));
        }
        if ($except !== 'stock' && $filters['stock']) {
            $query->whereRaw(ItemBundles::effectiveQuantitySql().($filters['stock'] === 'available' ? ' > 0' : ' = 0'));
        }
        if ($except !== 'barcode' && $filters['barcode']) {
            $query->when($filters['barcode'] === 'yes', fn ($q) => $q->whereNotNull('ean'), fn ($q) => $q->whereNull('ean'));
        }
        foreach ($filters as $key => $value) {
            if ($key === $except || $value === null || ! str_starts_with($key, ItemAttributeValues::PREFIX)) {
                continue;
            }
            $code = substr($key, strlen(ItemAttributeValues::PREFIX));
            // Both a scalar and an array of choices are encoded as JSONB. Bound both code and value.
            $query->whereRaw("(extra::jsonb ->> ? = ? or (jsonb_typeof(extra::jsonb -> ?) = 'array' and extra::jsonb -> ? @> jsonb_build_array(CAST(? AS text))))", [$code, $value, $code, $code, $value]);
        }
        if ($filters['search'] !== '') {
            $query->where(function (Builder $q) use ($filters, $org, $permissions) {
                foreach (SearchKeyboardLayout::variants($filters['search']) as $search) {
                    $q->orWhere(fn (Builder $matching) => self::search($matching, $org, $permissions, $search));
                }
            });
        }

        return $query;
    }

    /** @param Builder<Item> $query */
    private static function search(Builder $query, Organization $org, PermissionSet $permissions, string $search): void
    {
        $query->whereSearchLiteral($search);
        $candidates = app(ItemSearchCandidates::class)->ids($org, $permissions, $search);
        if ($candidates !== []) {
            $query->orWhereIn('items.id', $candidates);
        }
        if ($permissions->allows(PermissionNames::BRANDS_VIEW)) {
            $query->orWhereHas('brand', fn ($brand) => $brand->forOrganization($org)->whereSearchLiteral($search));
        }
        if ($permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW)) {
            $query->orWhereExists(ItemAttributeSearch::matching($org, $search)->toBase());
        }
        if ($permissions->allows(PermissionNames::SERIAL_NUMBERS_VIEW)) {
            $query->orWhereHas('serialNumbers', fn ($serials) => $serials->where('serial_number', 'ilike', SearchPattern::containsLiteral($search)));
        }
    }

    /**
     * @param  Builder<Item>  $query
     * @return Builder<Item>
     */
    public static function order(Builder $query, string $sort): Builder
    {
        match ($sort) {
            DirectorySort::NameAsc->value, DirectorySort::NameDesc->value => $query->orderByTranslation('name', DirectorySort::from($sort)->direction()),
            DirectorySort::QuantityAsc->value => $query->orderBy('effective_quantity'),
            DirectorySort::QuantityDesc->value => $query->orderByDesc('effective_quantity'),
            DirectorySort::Oldest->value => $query->orderBy('created_at'),
            default => $query->orderByDesc('created_at'),
        };

        return $query->orderBy('id');
    }
}
