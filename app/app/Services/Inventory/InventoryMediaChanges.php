<?php

namespace App\Services\Inventory;

use App\Models\Contracts\InventoryMediaOwner;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Tracks file replacements alongside a single database transaction. */
final class InventoryMediaChanges
{
    private (Model&InventoryMediaOwner)|null $entity = null;

    /** @var list<string> */
    private array $created = [];

    /** @var list<string> */
    private array $replaced = [];

    public function __construct(private readonly InventoryMedia $media) {}

    /**
     * Run one inventory write with compensating file cleanup on database failure.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function transaction(Closure $callback): mixed
    {
        try {
            $result = DB::transaction($callback);
        } catch (Throwable $error) {
            $this->rollback();
            throw $error;
        }
        $this->commit();

        return $result;
    }

    /** @param array<string,mixed> $values */
    public function apply(Model&InventoryMediaOwner $entity, array $values): void
    {
        $this->entity = $entity;
        foreach ($entity->inventoryMediaFields() as $field) {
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
            if ($field === 'image') {
                LegacyDirectoryPhoto::clear($entity);
            }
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
