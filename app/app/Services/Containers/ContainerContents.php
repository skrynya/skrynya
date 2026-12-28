<?php

namespace App\Services\Containers;

use App\Authorization\PermissionSet;
use App\Models\Storage\Container;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ContainerContents
{
    public const LIMIT = ContainerPlacementWriter::LIMIT;

    public function __construct(private ContainerDraftRows $draft, private ContainerPlacementWriter $writer) {}

    /**
     * @param  list<int>  $ids
     * @return list<array<string, mixed>>
     */
    public function draftRows(Organization $org, PermissionSet $permissions, array $ids): array
    {
        return $this->draft->rows($org, $permissions, $ids);
    }

    /** Called inside the container writer's organization lock and transaction.
     * @param  array<string|int, mixed>  $input
     */
    public function add(Organization $org, PermissionSet $permissions, Container $container, array $input): void
    {
        $this->writer->add($org, $permissions, $container, $input);
    }

    public function remove(Organization $org, PermissionSet $permissions, int $containerId, int $placement): void
    {
        $this->writer->remove($org, $permissions, $containerId, $placement);
    }
}
