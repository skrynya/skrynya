<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Models\Items\CustomAttribute;
use App\Services\CustomAttributes\AttributeOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final class AttributeOptionsResolver implements FieldResolver
{
    /** @return array<string|int,mixed> */
    public function resolve(Model $model, Request $request, ResourceField $field): array
    {
        if (! $model instanceof CustomAttribute) {
            throw new LogicException('Unexpected resource model.');
        }

        return app(AttributeOptions::class)->rows($model);
    }
}
