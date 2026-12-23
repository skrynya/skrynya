<?php

namespace App\Onboarding;

final class ItemCatalogStep extends CatalogPresetStep
{
    public const POSITION = 5;

    public const KEY = 'item_catalog';

    public function key(): string
    {
        return self::KEY;
    }
}
