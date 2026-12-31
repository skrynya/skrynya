<?php

namespace App\Services\Search;

/** SQL fragments shared by literal search and indexed projections. */
final readonly class SearchExpression
{
    /** @param list<string> $bindings */
    public function __construct(public string $sql, public array $bindings = []) {}
}
