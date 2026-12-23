<?php

namespace App\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Skrynya\Laravel\JsonExtra\Concerns\HasExtraData;
use Skrynya\Laravel\Organizations\Concerns\BelongsToOrganization;
use Skrynya\Laravel\Shortflake\Concerns\HasShortflakeId;
use Skrynya\Laravel\Translations\Concerns\HasTranslations;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

/** Common model for organization-owned inventory pivot tables with Shortflake IDs. */
class InventoryPivot extends Pivot
{
    use BelongsToOrganization, HasExtraData, HasShortflakeId, HasTranslations, HasUserStamps;
}
