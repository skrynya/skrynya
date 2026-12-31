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
     * @param  Closure(): (Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>)  $query
     * @param  Closure(Model): array<array-key,mixed>  $present
     */
    public function __construct(public Closure $query, public Closure $present) {}
}
