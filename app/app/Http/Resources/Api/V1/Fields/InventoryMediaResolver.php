<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Models\Contracts\InventoryMediaOwner;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final readonly class InventoryMediaResolver implements FieldResolver
{
    public function __construct(private InventoryMedia $media) {}

    public function resolve(Model $model, Request $request, ResourceField $field): ?string
    {
        if (! $model instanceof InventoryMediaOwner) {
            throw new LogicException('The model must own inventory media.');
        }

        return $this->media->url($model, $field->source, api: true);
    }
}
