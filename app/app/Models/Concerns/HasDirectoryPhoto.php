<?php

namespace App\Models\Concerns;

use App\Models\General\DirectoryPhoto;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

trait HasDirectoryPhoto
{
    /** @return HasOne<DirectoryPhoto, $this> */
    public function directoryPhoto(): HasOne
    {
        return $this->hasOne(DirectoryPhoto::class, Str::singular($this->getTable()).'_id')
            ->select(['id', 'organization_id', 'person_id', 'vehicle_id', 'revision'])
            ->whereNotNull('raster_bytes');
    }
}
