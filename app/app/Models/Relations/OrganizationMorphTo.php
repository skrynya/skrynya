<?php

namespace App\Models\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Restrict polymorphic links to inventory models and the owning organization.
 *
 * @extends MorphTo<Model, Model>
 */
final class OrganizationMorphTo extends MorphTo
{
    /** @param list<string> $allowed */
    public function __construct(Builder $query, Model $parent, $foreignKey, $ownerKey, $type, $relation, private readonly array $allowed)
    {
        parent::__construct($query, $parent, $foreignKey, $ownerKey, $type, $relation);
    }

    public function getResults()
    {
        return InventoryMorphs::target($this->child->getAttribute($this->morphType), $this->allowed) === null ? null : parent::getResults();
    }

    protected function getResultsByType($type)
    {
        return InventoryMorphs::target($type, $this->allowed) === null ? new Collection : parent::getResultsByType($type);
    }

    protected function matchToMorphParents($type, Collection $results)
    {
        foreach ($results as $result) {
            $key = $this->getDictionaryKey($result->getKey());
            foreach ($this->dictionary[$type][$key] ?? [] as $model) {
                if ($model->getAttribute('organization_id') !== null && (string) $model->getAttribute('organization_id') === (string) $result->getAttribute('organization_id')) {
                    $model->setRelation($this->relationName, $result);
                }
            }
        }
    }
}
