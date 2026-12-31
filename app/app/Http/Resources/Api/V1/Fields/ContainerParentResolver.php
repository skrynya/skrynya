<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Models\Storage\Container;
use App\Services\Containers\ContainerParents;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final class ContainerParentResolver implements FieldResolver
{
    public function resolve(Model $model, Request $request, ResourceField $field): ?string
    {
        if (! $model instanceof Container) {
            throw new LogicException('Unexpected resource model.');
        }

        return ContainerParents::current($model);
    }
}
