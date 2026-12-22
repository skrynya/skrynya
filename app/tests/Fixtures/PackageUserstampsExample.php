<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Userstamps\Concerns\HasUserStamps;

final class PackageUserstampsExample extends Model
{
    use HasUserStamps;

    protected $table = 'items';

    protected $fillable = ['id', 'organization_id', 'name'];

    public $incrementing = false;
}
