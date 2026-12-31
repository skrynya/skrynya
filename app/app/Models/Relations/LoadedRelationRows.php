<?php

namespace App\Models\Relations;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** Read an already-loaded to-many relation without triggering lazy loading. */
final class LoadedRelationRows
{
    /**
     * @template T of Model
     *
     * @param  class-string<T>  $type
     * @return Collection<int, T>
     */
    public static function get(Model $model, string $relation, string $type): Collection
    {
        $rows = $model->getRelation($relation);
        if (! $rows instanceof Collection) {
            throw new \LogicException('Expected a loaded to-many relation.');
        }
        $rows->ensure($type);

        /** @var Collection<int, T> $rows */
        return $rows;
    }
}
