<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

/** Explicit API projection; the model's default resource is the compact representation. */
abstract class EntityResource extends JsonResource
{
    protected bool $detail = false;

    public function withDetails(bool $detail = true): static
    {
        $this->detail = $detail;

        return $this;
    }

    /** @param class-string<EntityResource>|null $resourceClass */
    public static function present(Model $model, bool $detail = false, ?string $resourceClass = null): array
    {
        $resource = $model->toResource($resourceClass);
        if (! $resource instanceof self) {
            throw new LogicException('The model must resolve an entity API resource.');
        }

        return $resource->withDetails($detail)->resolve();
    }
}
