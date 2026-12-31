<?php

namespace App\Http\Resources\Api\V1\Fields;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\MissingValue;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final class LoadedRelationIdsResolver implements FieldResolver
{
    /** @return array<int,int|string>|MissingValue */
    public function resolve(Model $model, Request $request, ResourceField $field): array|MissingValue
    {
        if (! $model->relationLoaded($field->source)) {
            return new MissingValue;
        }

        $relation = $model->getRelation($field->source);
        if (! $relation instanceof Collection) {
            throw new LogicException('The resource field requires a loaded to-many relation.');
        }

        return $relation->modelKeys();
    }
}
