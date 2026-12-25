<?php

namespace App\Services\Directories;

use Illuminate\Database\Eloquent\Builder;

/** Count filter facets in one aggregate query; only authorized relations are selected. */
final class DirectoryFilterCounts
{
    /** @param array<string, array{sql: string, bindings: array}> $conditions @param array<string, bool> $relations */
    public function read(Builder $query, array $conditions = [], array $relations = []): array
    {
        $columns = ['count(*) as total'];
        $bindings = [];
        foreach ($conditions as $key => $condition) {
            $columns[] = 'count(*) filter (where '.$condition['sql'].') as '.$key;
            array_push($bindings, ...$condition['bindings']);
        }
        foreach ($relations as $relation => $visible) {
            if ($visible) {
                $query->withExists($relation.' as has_'.$relation);
                $columns[] = 'count(*) filter (where has_'.$relation.') as has_'.$relation;
            }
        }
        $result = $query->getModel()->getConnection()->query()->fromSub($query->toBase(), 'facets')
            ->selectRaw(implode(', ', $columns), $bindings)->first();
        $counts = array_map('intval', (array) $result);
        foreach ($relations as $relation => $visible) {
            if (! $visible) {
                $counts['has_'.$relation] = null;
            }
        }

        return $counts;
    }
}
