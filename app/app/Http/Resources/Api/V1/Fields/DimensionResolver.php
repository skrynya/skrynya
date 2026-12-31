<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Services\Measurements\DimensionFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;
use Skrynya\Laravel\Measurements\Dimension;

final class DimensionResolver implements FieldResolver
{
    /** @return array<string,mixed>|null */
    public function resolve(Model $model, Request $request, ResourceField $field): ?array
    {
        $dimension = $model->getAttributeValue($field->source);
        if ($dimension !== null && ! $dimension instanceof Dimension) {
            throw new LogicException('The resource field requires a dimension.');
        }

        return DimensionFields::values($dimension);
    }
}
