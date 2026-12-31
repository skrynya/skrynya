<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Services\Directories\DirectoryFilterCounts;
use Illuminate\Database\Eloquent\Builder;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ContainerFacets
{
    public function __construct(private ContainerFilters $filters, private DirectoryFilterCounts $counts) {}

    /**
     * @param  Builder<Container>  $base
     * @param  array<string, mixed>  $filters
     * @return list<array<string, mixed>>
     */
    public function groups(Builder $base, Organization $org, PermissionSet $permissions, array $filters): array
    {
        $matching = fn (string $key) => $this->filters->apply(clone $base, $filters, $key);

        $groups = [$this->status($matching('status'))];
        if ($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW)) {
            $groups[] = $this->types($matching('container_type_id'), $org, $filters['container_type_id'] ?? null);
        }
        $groups[] = $this->parents($matching('parent_filter'), $org, $permissions, $filters['parent_filter'] ?? null);
        if ($permissions->allows(PermissionNames::ITEMS_VIEW)) {
            $groups[] = $this->presence($matching('contents_filter'), 'contents_filter', 'items', 'container.contents', 'package');
        }
        $groups[] = $this->presence($matching('nesting_filter'), 'nesting_filter', 'children', 'container.children', 'boxes');

        return $groups;
    }

    /**
     * @param  Builder<Container>  $query
     * @return array<array-key,mixed>
     */
    private function status(Builder $query): array
    {
        $counts = $this->counts->read($query->select('id', 'is_active'), [
            'active' => ['sql' => 'is_active', 'bindings' => []],
            'inactive' => ['sql' => 'not is_active', 'bindings' => []],
        ]);

        return $this->group('status', 'location.status', 'activity', $counts['total'], [
            ['value' => 'active', 'label' => __('location.active'), 'icon' => 'check', 'count' => $counts['active']],
            ['value' => 'inactive', 'label' => __('location.inactive'), 'icon' => 'ban', 'count' => $counts['inactive']],
        ]);
    }

    /**
     * @param  Builder<Container>  $query
     * @return array<array-key,mixed>
     */
    private function types(Builder $query, Organization $org, ?int $selected): array
    {
        $counts = $query->select('container_type_id')->selectRaw('count(*) as aggregate')
            ->groupBy('container_type_id')->toBase()->pluck('aggregate', 'container_type_id');
        $ids = $counts->keys()->push($selected)->filter()->unique()->values()->all();
        $options = ContainerType::query()->forOrganization($org)->whereKey($ids)
            ->orderByTranslation('name')->get()->map(fn (ContainerType $type) => [
                'value' => $type->id,
                'label' => $type->translated_name,
                'icon' => $type->icon,
                'color' => $type->color,
                'count' => (int) ($counts[$type->id] ?? 0),
            ])->all();

        return $this->group('container_type_id', 'container.type', 'box', (int) $counts->sum(), array_values($options));
    }

    /**
     * @param  Builder<Container>  $query
     * @return array<array-key,mixed>
     */
    private function parents(Builder $query, Organization $org, PermissionSet $permissions, ?string $selected): array
    {
        $counts = $this->parentCounts($query);
        $keys = array_keys($counts);
        if ($selected !== null) {
            $keys[] = $selected;
        }
        $options = array_map(fn ($option) => [
            'value' => $option['value'],
            'label' => $option['label'],
            'icon' => $option['icon'],
            'count' => $counts[$option['value']] ?? 0,
        ], ContainerParents::options($org, $permissions, $keys));
        $options[] = ['value' => 'unassigned', 'label' => __('container.unassigned'), 'icon' => 'map-pin-off', 'count' => $counts['unassigned'] ?? 0];
        if ($selected !== null && ! in_array($selected, array_column($options, 'value'), true)) {
            $options[] = ['value' => $selected, 'label' => __('container.unavailable_parent'), 'icon' => 'map-pin-off', 'count' => 0];
        }

        return $this->group('parent_filter', 'container.storage', 'map-pin', array_sum($counts), $options);
    }

    /**
     * @param  Builder<Container>  $query
     * @return array<string, int>
     */
    private function parentCounts(Builder $query): array
    {
        $rows = $query->select(['parent_type', 'parent_id', 'parent_container_id'])
            ->selectRaw('count(*) as aggregate')->groupBy('parent_type', 'parent_id', 'parent_container_id')->get();
        $counts = [];
        foreach ($rows as $row) {
            $key = ContainerParents::current($row) ?? 'unassigned';
            $counts[$key] = ($counts[$key] ?? 0) + (int) $row->getAttribute('aggregate');
        }

        return $counts;
    }

    /**
     * @param  Builder<Container>  $query
     * @param  literal-string  $relation
     * @return array<array-key,mixed>
     */
    private function presence(Builder $query, string $key, string $relation, string $label, string $icon): array
    {
        $counts = $this->counts->read($query->select('id'), relations: [$relation => true]);
        $present = $counts['has_'.$relation];

        return $this->group($key, $label, $icon, $counts['total'], [
            ['value' => 'yes', 'label' => __('item.yes'), 'icon' => 'check', 'count' => $present],
            ['value' => 'no', 'label' => __('item.no'), 'icon' => 'ban', 'count' => $counts['total'] - $present],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $options
     * @return array<string, mixed>
     */
    private function group(string $key, string $label, string $icon, int $total, array $options): array
    {
        return ['key' => $key, 'label' => __($label), 'icon' => $icon, 'kind' => 'choice', 'options' => [
            ['value' => null, 'label' => __('location.all'), 'icon' => 'layers', 'count' => $total], ...$options,
        ]];
    }
}
