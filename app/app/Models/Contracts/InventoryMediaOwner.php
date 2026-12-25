<?php

namespace App\Models\Contracts;

interface InventoryMediaOwner
{
    /** @return list<string> */
    public function inventoryMediaFields(): array;

    public function inventoryMediaRouteParameter(): string;
}
