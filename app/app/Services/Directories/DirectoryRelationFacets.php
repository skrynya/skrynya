<?php

namespace App\Services\Directories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class DirectoryRelationFacets
{
    /**
     * Count only related entries of the matched directory rows, in one scoped aggregate.
     *
     * @param  Builder<covariant Model>  $matching
     * @return array<int|string, int>
     */
    public static function count(Builder $matching, string $relationName, Organization $org): array
    {
        $model = $matching->getModel();
        $relation = $model->{$relationName}();
        if (! $relation instanceof BelongsToMany) {
            throw new LogicException('A directory relation facet must be a many-to-many relation.');
        }
        $relatedKey = $relation->getRelatedPivotKeyName();
        $foreignKey = $relation->getForeignPivotKeyName();
        $ids = (clone $matching)->reorder()->select($model->getQualifiedKeyName())->toBase();

        return $relation->newPivotStatement()
            ->where('organization_id', $org->id)
            ->whereIn($foreignKey, $ids)
            ->select($relatedKey)
            ->selectRaw('count(*) as aggregate')
            ->groupBy($relatedKey)
            ->pluck('aggregate', $relatedKey)
            ->map(fn ($count) => (int) $count)->all();
    }

    /**
     * Only display nonempty options, but keep the current selection visible when it has zero results.
     *
     * @param  array<int, array{value: int|string, label: string, icon: string, color?: string, image?: string|null}>  $choices
     * @param  array<int|string, int>  $counts
     * @return list<array{value: int|string, labelText: string, icon: string, count: string, color?: string, image?: string|null}>
     */
    public static function options(array $choices, array $counts, string|int|null $selected, string $prefix): array
    {
        return array_values(array_map(fn ($option) => [
            'value' => $option['value'], 'labelText' => $option['label'], 'icon' => $option['icon'],
            'count' => $prefix.':'.$option['value'],
            ...(isset($option['image']) ? ['image' => $option['image']] : []),
            ...(isset($option['color']) ? ['color' => $option['color']] : []),
        ], array_filter($choices, fn ($option) => isset($counts[$option['value']]) || ($selected !== null && (string) $option['value'] === (string) $selected))));
    }

    /**
     * @param  array<int|string, int>  $counts
     * @return array<string, int>
     */
    public static function prefixedCounts(array $counts, string $prefix, string|int|null $selected = null): array
    {
        if ($selected !== null) {
            $counts[$selected] ??= 0;
        }
        $result = [];
        foreach ($counts as $key => $value) {
            $result[$prefix.':'.$key] = $value;
        }

        return $result;
    }
}
