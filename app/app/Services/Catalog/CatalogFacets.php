<?php

namespace App\Services\Catalog;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Services\Directories\DirectoryFilterSchema;
use App\Services\Directories\DirectoryRelationFacets;
use Skrynya\Laravel\Organizations\Models\Organization;

/** Assemble contextual filter groups without loading directory records or individual relations. */
final readonly class CatalogFacets
{
    public function __construct(private DirectoryFilterSchema $schema) {}

    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $choices
     * @return array<int, mixed>
     */
    public function groups(CatalogKind $kind, Organization $org, PermissionSet $permissions, array $filters, array $choices): array
    {
        $facets = [];
        $filterCaps = ['usage' => $permissions->allows(PermissionNames::ITEMS_VIEW)];

        if ($kind->hasColor()) {
            $families = CatalogQuery::matching($kind, $org, $filters, 'color_family')
                ->selectRaw(CatalogColorFamily::expression($kind).' as family, count(*) as aggregate')
                ->groupBy('family')->toBase()->pluck('aggregate', 'family')
                ->map(fn ($count) => (int) $count)->all();
            // NULL is an empty string key after pluck. Ignore unclassifiable legacy colors.
            unset($families['']);
            $facets['color_family'] = [array_map(fn (CatalogColorFamily $family) => [
                'value' => $family->value, 'label' => __('catalog.colors.'.$family->value),
                'icon' => 'palette', 'color' => $family->swatch(),
            ], CatalogColorFamily::cases()), $families];
        }

        if ($kind === CatalogKind::Categories) {
            $parents = CatalogQuery::matching($kind, $org, $filters, 'parent')
                ->select('parent_id')->selectRaw('count(*) as aggregate')
                ->groupBy('parent_id')->toBase()->pluck('aggregate', 'parent_id')
                ->mapWithKeys(fn ($count, $parent) => [$parent === '' ? CatalogQuery::ROOT_PARENT : $parent => (int) $count])->all();
            $facets['parent'] = [[
                ['value' => CatalogQuery::ROOT_PARENT, 'label' => __('catalog.root'), 'icon' => 'folder-root'],
                ...array_map(fn ($option) => ['value' => (string) $option['value'], 'label' => $option['label'], 'icon' => $option['icon']], $choices['parent_id'] ?? []),
            ], $parents];
        }

        foreach (CatalogAssociations::visible($kind, $permissions) as $field => [, $relation]) {
            $key = str_replace('_ids', '_id', $field);
            $matching = CatalogQuery::matching($kind, $org, $filters, $key);
            $relatedCounts = DirectoryRelationFacets::count($matching, $relation, $org);
            $facets[$key] = [$choices[$field] ?? [], $relatedCounts];
            $presence = str_replace('_ids', '_presence', $field);
            $filterCaps[$presence] = $relatedCounts !== [] || $filters[$presence] !== null;
        }

        $counts = $dynamic = [];
        foreach ($facets as $key => [$options, $facetCounts]) {
            $counts += DirectoryRelationFacets::prefixedCounts($facetCounts, $key, $filters[$key]);
            $dynamic[$key] = DirectoryRelationFacets::options($options, $facetCounts, $filters[$key], $key);
            $filterCaps[$key] = $dynamic[$key] !== [];
        }

        return $this->schema->build($kind->value, $filterCaps, $counts, $dynamic);
    }
}
