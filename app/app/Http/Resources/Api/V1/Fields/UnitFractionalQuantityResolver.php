<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Models\General\UnitOfMeasurement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final class UnitFractionalQuantityResolver implements FieldResolver
{
    public function resolve(Model $model, Request $request, ResourceField $field): bool
    {
        if (! $model instanceof UnitOfMeasurement) {
            throw new LogicException('Unexpected resource model.');
        }

        return $model->allowsFractionalQuantity();
    }
}
