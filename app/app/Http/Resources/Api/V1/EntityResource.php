<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Database\Eloquent\Model;
use LogicException;
use Skrynya\Laravel\ApiResources\AttributeResource;

/** Explicit API projection; the model's default resource is the compact representation. */
abstract class EntityResource extends AttributeResource
{
    /**
     * @param  class-string<AttributeResource>|null  $resourceClass
     * @return array<string,mixed>
     */
    public static function present(Model $model, bool $detail = false, ?string $resourceClass = null): array
    {
        $resource = $model->toResource($resourceClass);
        if (! $resource instanceof AttributeResource) {
            throw new LogicException('The model must resolve an entity API resource.');
        }

        return $resource->withDetails($detail)->resolve();
    }
}
