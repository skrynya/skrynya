<?php

namespace App\Services\Directories;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

final readonly class EntitySectionSource
{
    /**
     * Supply a fresh, already tenant-scoped query and a row presenter.
     *
     * @param  Closure(): Builder|Relation  $query
     * @param  Closure(Model): array  $present
     */
    public function __construct(public Closure $query, public Closure $present) {}
}
