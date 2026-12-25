<?php

namespace App\Services\Inventory;

use App\Models\Floor\Floor;
use App\Models\Location\Location;
use App\Models\Room\Room;

/** Tracks file replacements alongside a single database transaction. */
final class InventoryMediaChanges
{
    private Location|Floor|Room|null $entity = null;

    /** @var list<string> */
    private array $created = [];

    /** @var list<string> */
    private array $replaced = [];

    public function __construct(private readonly InventoryMedia $media) {}

    public function apply(Location|Floor|Room $entity, array $values): void
    {
        $this->entity = $entity;
        foreach (InventoryMedia::FIELDS as $field) {
            if (! array_key_exists($field, $values) || $values[$field] === 'keep') {
                continue;
            }
            $previous = $entity->getAttribute($field);
            $path = $values[$field] === null ? null : $this->media->store($entity, $field, $values[$field]);
            if ($path !== null) {
                $this->created[] = $path;
            }
            if (is_string($previous)) {
                $this->replaced[] = $previous;
            }
            $entity->setAttribute($field, $path);
        }
    }

    /** Only after a successful database transaction. */
    public function commit(): void
    {
        $this->remove($this->replaced);
    }

    /** On transaction failure, leave the previous files intact. */
    public function rollback(): void
    {
        $this->remove($this->created);
    }

    /** @param list<string> $paths */
    private function remove(array $paths): void
    {
        if ($this->entity === null) {
            return;
        }
        foreach ($paths as $path) {
            $this->media->remove($this->entity, $path);
        }
    }
}
