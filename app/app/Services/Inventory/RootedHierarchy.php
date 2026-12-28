<?php

namespace App\Services\Inventory;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Tpetry\PostgresqlEnhanced\Query\Builder as PostgresBuilder;

final class RootedHierarchy
{
    private const CTE = 'hierarchy_ancestors';

    /**
     * Match a parent only if its chain reaches a root without visiting the excluded record.
     * All recursive branches retain the caller's organization scope.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $scope
     * @return Builder<TModel>
     */
    public static function query(Builder $scope, string $parentColumn, int $parentId, ?int $excludedId = null): Builder
    {
        $model = $scope->getModel();
        $key = $model->getQualifiedKeyName();
        $parent = $model->qualifyColumn($parentColumn);
        $columns = [$key, $parent];

        $ancestors = (clone $scope)->whereKey($parentId)->select($columns)
            ->when($excludedId !== null, fn (Builder $query) => $query->whereKeyNot($excludedId));
        $parents = (clone $scope)->select($columns)
            ->join(self::CTE, self::CTE.'.'.$parentColumn, '=', $key)
            ->when($excludedId !== null, fn (Builder $query) => $query->whereKeyNot($excludedId));

        // UNION over stable IDs terminates even on malformed legacy cycles.
        $ancestors->union($parents->toBase());
        $query = (clone $scope)->whereKey($parentId);
        $postgres = $query->getQuery();
        if (! $postgres instanceof PostgresBuilder) {
            throw new LogicException('Inventory hierarchy requires PostgreSQL Enhanced.');
        }
        $postgres->withExpression(self::CTE, $ancestors->toBase(), ['recursive' => true]);

        return $query->whereExists(fn ($query) => $query->from(self::CTE)->whereNull($parentColumn));
    }
}
