<?php

namespace App\Services\Items;

use App\Authorization\PermissionSet;
use App\Services\Directories\DirectoryRelationFacets;
use Illuminate\Support\Arr;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemFacets
{
    /**
     * @param  array<string, mixed>  $filters
     * @param  array<string, mixed>  $choices
     * @return list<array<string,mixed>>
     */
    public function groups(Organization $org, PermissionSet $permissions, array $filters, array $choices): array
    {
        $groups = [];
        foreach (ItemReferences::visible($permissions) as $field => [, $relation, , $many, $icon]) {
            $key = $many ? str_replace('_ids', '_id', $field) : $field;
            $query = ItemQuery::matching($org, $permissions, $filters, $key);
            $counts = $many ? DirectoryRelationFacets::count($query, $relation, $org) : $query->whereNotNull($field)->select($field)->selectRaw('count(*) as aggregate')->groupBy($field)->toBase()->pluck('aggregate', $field)->map(fn ($count) => (int) $count)->all();
            $options = [];
            foreach ($choices[$field] ?? [] as $choice) {
                $id = $choice['value'];
                if (! isset($counts[$id]) && $filters[$key] !== $id) {
                    continue;
                }
                $options[] = ['value' => $id, 'label' => $choice['label'], 'icon' => $choice['icon'], ...Arr::only($choice, ['flag', 'image', 'color', 'colorMode', 'foregroundColor']), 'count' => $counts[$id] ?? 0];
            }
            if ($options !== []) {
                $groups[] = ['key' => $key, 'label' => __('item.filters.'.$key), 'icon' => $icon, 'kind' => 'choice', 'options' => [['value' => null, 'label' => __('location.all'), 'icon' => 'layers', 'count' => null], ...$options]];
            }
        }
        foreach (['stock' => ['available', 'empty'], 'barcode' => ['yes', 'no']] as $key => $values) {
            $query = ItemQuery::matching($org, $permissions, $filters, $key);
            $expression = $key === 'stock' ? ItemBundles::effectiveQuantitySql().' > 0' : 'ean is not null';
            $counts = $query->selectRaw("count(*) filter (where $expression) as positive, count(*) filter (where not ($expression)) as negative")->toBase()->first();
            $options = [];
            foreach ($values as $index => $value) {
                $count = (int) ($index === 0 ? $counts->positive : $counts->negative);
                if ($count > 0 || $filters[$key] === $value) {
                    $options[] = ['value' => $value, 'label' => __('item.filters.'.$value), 'icon' => $index === 0 ? 'check' : 'ban', 'count' => $count];
                }
            }
            if ($options !== []) {
                $groups[] = ['key' => $key, 'label' => __('item.filters.'.$key), 'icon' => $key === 'stock' ? 'boxes' : 'barcode', 'kind' => 'choice', 'options' => [['value' => null, 'label' => __('location.all'), 'icon' => 'layers', 'count' => null], ...$options]];
            }
        }

        return $groups;
    }
}
