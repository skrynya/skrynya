<?php

namespace App\Onboarding;

final class StorageCatalogStep extends CatalogPresetStep
{
    public const POSITION = 4;

    public const KEY = 'storage_catalog';

    public function key(): string
    {
        return self::KEY;
    }
}
