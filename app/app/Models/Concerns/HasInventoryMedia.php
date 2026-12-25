<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasInventoryMedia
{
    /** @return list<string> */
    public function inventoryMediaFields(): array
    {
        return array_values(array_intersect(['image', 'image_header'], $this->getFillable()));
    }

    public function inventoryMediaRouteParameter(): string
    {
        return Str::singular($this->getTable());
    }
}
