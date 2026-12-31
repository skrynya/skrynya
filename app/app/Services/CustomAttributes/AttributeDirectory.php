<?php

namespace App\Services\CustomAttributes;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Directories\DirectorySort;
use App\Enums\Items\CustomAttributeType;
use App\Forms\Attributes\DeleteConfirmation;
use App\Http\Resources\Api\V1\EntityResource;
use App\Http\Responses\ApiPagination;
use App\Models\Items\CustomAttribute;
use App\Services\Directories\DirectoryFilterCounts;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\DirectoryRelationFacets;
use App\Services\Search\DirectorySearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class AttributeDirectory
{
    public const array SORTS = [DirectorySort::CustomOrder, ...DirectorySort::NAME_DATE];

    private const FLAGS = ['is_required', 'is_filterable', 'is_searchable'];

    public function __construct(private AttributeFields $fields, private DirectoryFilterCounts $counts, private DirectoryFilterSchema $filters) {}

    /** @return array<string,bool> */
    public function capabilities(PermissionSet $permissions): array
    {
        return ['canCreate' => $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_CREATE), 'canEdit' => $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_EDIT), 'canDelete' => $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_DELETE)];
    }

    /** @return Builder<CustomAttribute> */
    private function base(Organization $org, PermissionSet $permissions, bool $detail): Builder
    {
        $query = CustomAttribute::query()->forOrganization($org)
            ->withExists(['categories as categories_exists', 'tags as tags_exists', 'applicableItemTypes as applicable_item_types_exists']);
        if ($detail) {
            foreach (AttributeScopes::authorized($permissions) as [, $relation]) {
                $query->with($relation.':id');
            }
        }

        return $query;
    }

    /** @param Builder<CustomAttribute> $query */
    private function global(Builder $query, bool $global): void
    {
        $query->where(function (Builder $q) use ($global): void {
            if ($global) {
                $q->doesntHave('categories')->doesntHave('tags')->doesntHave('applicableItemTypes')
                    ->whereRaw("(item_types is null or item_types::jsonb in ('null'::jsonb, '[]'::jsonb))");
            } else {
                $q->has('categories')->orHas('tags')->orHas('applicableItemTypes')
                    ->orWhereRaw("(item_types::jsonb not in ('null'::jsonb, '[]'::jsonb))");
            }
        });
    }

    /** @return array<string,mixed> */
    public function index(Request $request, Organization $org, PermissionSet $permissions, bool $api = false): array
    {
        $caps = $this->capabilities($permissions);
        $rules = [
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(CustomAttributeType::class)],
            'status' => ['nullable', 'in:active,inactive'],
            'scope' => ['nullable', 'in:global,scoped'],
            'sort' => ['nullable', Rule::enum(DirectorySort::class)->only(self::SORTS)],
        ];
        foreach (self::FLAGS as $flag) {
            if ($api && in_array($request->query($flag), ['true', 'false'], true)) {
                $request->query->set($flag, $request->query($flag) === 'true');
            }
            $rules[$flag] = ['nullable', 'boolean'];
        }
        foreach (AttributeScopes::RELATIONS as $field => $definition) {
            $rules[str_replace('_ids', '_id', $field)] = ['nullable', new ShortflakeId];
        }
        $values = $request->validate($rules);
        $filters = ['search' => trim($values['search'] ?? ''), 'type' => $values['type'] ?? null, 'status' => $values['status'] ?? null, 'scope' => $values['scope'] ?? null, 'sort' => $values['sort'] ?? DirectorySort::CustomOrder->value];
        foreach (self::FLAGS as $flag) {
            $filters[$flag] = $request->boolean($flag);
        }
        foreach (AttributeScopes::RELATIONS as $field => [$model, $relation, $permission]) {
            $key = str_replace('_ids', '_id', $field);
            $id = isset($values[$key]) ? (int) $values[$key] : null;
            if ($id !== null) {
                abort_unless($permissions->allows($permission), 403);
                $model::query()->forOrganization($org)->findOrFail($id);
            }
            $filters[$key] = $id;
        }
        $query = $this->base($org, $permissions, ! $api && $caps['canEdit']);
        DirectorySearch::apply($query, $filters['search'], $org->id);
        $query->when($filters['type'], fn ($q, $value) => $q->where('type', $value))
            ->when($filters['status'], fn ($q, $value) => $q->where('is_active', $value === 'active'));
        if ($filters['scope'] !== null) {
            $this->global($query, $filters['scope'] === 'global');
        }
        foreach (self::FLAGS as $flag) {
            $query->when($filters[$flag], fn ($q) => $q->where($flag, true));
        }
        $relationFacetBase = clone $query;
        foreach (AttributeScopes::RELATIONS as $field => [, $relation]) {
            $key = str_replace('_ids', '_id', $field);
            if ($filters[$key] !== null) {
                $query->whereHas($relation, fn ($q) => $q->whereKey($filters[$key]));
            }
        }
        match ($filters['sort']) {
            DirectorySort::NameAsc->value, DirectorySort::NameDesc->value => $query->orderByTranslation('name', DirectorySort::from($filters['sort'])->direction()),
            DirectorySort::Newest->value => $query->latest(),
            DirectorySort::Oldest->value => $query->oldest(),
            default => $query->orderBy('sort_order')->orderBy('name'),
        };
        $query->orderBy('id');
        if ($api) {
            return [...ApiPagination::format($query->paginate(ApiPagination::perPage())->withQueryString()->through(fn (CustomAttribute $row) => EntityResource::present($row))), 'capabilities' => $caps];
        }

        $global = "not has_categories and not has_tags and not has_item_types and (item_types is null or item_types::jsonb in ('null'::jsonb, '[]'::jsonb))";
        // Use snake-case aliases explicitly; all facet counts are a single query.
        $facetQuery = CustomAttribute::query()->forOrganization($org)->select(['id', 'type', 'is_active', 'is_required', 'is_filterable', 'is_searchable', 'item_types'])
            ->withExists(['categories as has_categories', 'tags as has_tags', 'applicableItemTypes as has_item_types']);
        $conditions = ['global' => ['sql' => $global, 'bindings' => []], 'scoped' => ['sql' => 'not ('.$global.')', 'bindings' => []],
            'active' => ['sql' => 'is_active', 'bindings' => []], 'inactive' => ['sql' => 'not is_active', 'bindings' => []]];
        foreach (CustomAttributeType::cases() as $type) {
            $conditions['type_'.$type->value] = ['sql' => 'type = ?', 'bindings' => [$type->value]];
        }
        foreach (self::FLAGS as $flag) {
            $conditions[$flag] = ['sql' => $flag, 'bindings' => []];
        }
        $counts = $this->counts->read($facetQuery, $conditions);
        $scopeOptions = AttributeScopes::options($org, $permissions);
        $dynamic = [];
        $filterCaps = [];
        foreach ($scopeOptions as $field => $options) {
            $key = str_replace('_ids', '_id', $field);
            $matching = clone $relationFacetBase;
            foreach (AttributeScopes::RELATIONS as $otherField => [, $otherRelation]) {
                $otherKey = str_replace('_ids', '_id', $otherField);
                if ($otherKey !== $key && $filters[$otherKey] !== null) {
                    $matching->whereHas($otherRelation, fn ($q) => $q->whereKey($filters[$otherKey]));
                }
            }
            $relatedCounts = DirectoryRelationFacets::count($matching, AttributeScopes::RELATIONS[$field][1], $org);
            $counts += DirectoryRelationFacets::prefixedCounts($relatedCounts, $key, $filters[$key]);
            $dynamic[$key] = DirectoryRelationFacets::options(array_map(fn ($option) => [...$option, 'icon' => $option['icon'] ?: match ($field) {
                'category_ids' => 'folder', 'item_type_ids' => 'layers', default => 'tag'
            }], $options), $relatedCounts, $filters[$key], $key);
            $filterCaps[$field] = $dynamic[$key] !== [];
        }
        $types = array_map(fn ($type) => ['value' => $type->value, 'label' => 'custom_attribute.types.'.$type->value, 'icon' => $type->icon(), 'count' => 'type_'.$type->value], CustomAttributeType::cases());
        $dynamic['types'] = $types;

        return [
            'organization' => ['id' => $org->id, 'name' => $org->translated_name], ...$caps,
            'attributes' => $query->paginate(12)->withQueryString()->through(fn (CustomAttribute $row) => [
                'id' => $row->id, 'name' => $row->translated_name, 'code' => $row->code, 'type' => $row->type->value, 'typeIcon' => $row->type->icon(),
                'description' => $row->translated_description, 'icon' => $row->icon, 'isActive' => $row->is_active,
                'isRequired' => $row->is_required, 'isFilterable' => $row->is_filterable, 'isSearchable' => $row->is_searchable,
                'isGlobal' => $row->isGlobal(), 'optionCount' => count($row->options ?? []),
                ...($caps['canEdit'] ? ['edit' => $this->fields->editValues($row), 'editTranslations' => $this->fields->translationValues($row)] : []),
            ]),
            'filters' => $filters, 'filterGroups' => $this->filters->build('custom_attributes', $filterCaps, $counts, $dynamic),
            'formSchemas' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->schemas($permissions, $scopeOptions) : ['create' => null, 'edit' => null],
            'translationFields' => $caps['canCreate'] || $caps['canEdit'] ? $this->fields->translationFields() : [],
            'deleteDialog' => $caps['canDelete'] ? DeleteConfirmation::forModel(CustomAttribute::class)?->toArray() : null,
            'iconCopy' => __('onboarding_preview.icon_picker'),
        ];
    }

    /** @return array<array-key,mixed> */
    public function detail(Organization $org, PermissionSet $permissions, int $id): array
    {
        $row = $this->base($org, $permissions, true)->findOrFail($id);

        return ['data' => EntityResource::present($row, detail: true), 'capabilities' => $this->capabilities($permissions)];
    }
}
