<?php

namespace App\Models\Relations;

use App\Models\Floor\Floor;
use App\Models\General\Person;
use App\Models\Location\Location;
use App\Models\Room\Room;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Models\Storage\Shelf;
use App\Models\Storage\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Validation\ValidationException;

final class InventoryMorphs
{
    public const MAP = [
        'location' => Location::class, 'floor' => Floor::class, 'room' => Room::class,
        'equipment' => Equipment::class, 'shelf' => Shelf::class, 'container' => Container::class,
        'vehicle' => Vehicle::class, 'person' => Person::class,
    ];

    public const EQUIPMENT_PARENTS = ['location', 'floor', 'room'];

    public const CONTAINER_PARENTS = ['location', 'floor', 'room', 'equipment', 'shelf', 'vehicle'];

    public const SERIAL_LOCATIONS = ['location', 'floor', 'room', 'equipment', 'shelf', 'container', 'vehicle', 'person'];

    /**
     * @param  list<string>  $allowed
     * @return class-string<Model>|null
     */
    public static function target(?string $type, array $allowed): ?string
    {
        return $type !== null && in_array($type, $allowed, true) ? (self::MAP[$type] ?? null) : null;
    }

    /** @param list<string> $allowed */
    public static function to(Model $source, string $relation, string $typeColumn, string $idColumn, array $allowed): OrganizationMorphTo
    {
        $type = $source->getAttribute($typeColumn);
        $class = self::target($type, $allowed);
        $target = $class === null ? $source : (new $class)->setConnection($source->getConnectionName());
        $query = $target->newQuery()->setEagerLoads([]);
        if (($type !== null && $type !== '') || $source->getAttribute($idColumn) !== null) {
            if ($class === null || $source->getAttribute('organization_id') === null) {
                $query->whereNull($target->qualifyColumn('id'));
            } else {
                $query->where($target->qualifyColumn('organization_id'), $source->getAttribute('organization_id'));
            }
        }

        return new OrganizationMorphTo($query, $source, $idColumn, 'id', $typeColumn, $relation, $allowed);
    }

    /**
     * @template TRelated of Model
     * @template TSource of Model
     *
     * @param  TSource  $source
     * @param  class-string<TRelated>  $related
     * @return MorphMany<TRelated,TSource>
     */
    public static function many(Model $source, string $related, string $morph): MorphMany
    {
        $relation = $source->morphMany($related, $morph);
        $child = $relation->getRelated();
        $table = $source->getTable();

        // The correlated organization check also applies to eager loading mixed organizations.
        return $relation->whereExists(fn ($query) => $query->from($table.' as inventory_parent')->whereColumn('inventory_parent.id', $child->qualifyColumn($morph.'_id'))->whereColumn('inventory_parent.organization_id', $child->qualifyColumn('organization_id'))->select('inventory_parent.id'));
    }

    /** @param list<string> $allowed */
    public static function validate(Model $source, string $typeColumn, string $idColumn, array $allowed, bool $nullable = true): void
    {
        if ($source->exists && ! $source->isDirty([$typeColumn, $idColumn, 'organization_id'])) {
            return;
        }
        $type = $source->getAttribute($typeColumn);
        $id = $source->getAttribute($idColumn);
        if ($nullable && $type === null && $id === null) {
            return;
        }
        $class = self::target($type, $allowed);
        if ($class === null || $id === null || ! $class::on($source->getConnectionName())->where('organization_id', $source->getAttribute('organization_id'))->whereKey($id)->exists()) {
            throw ValidationException::withMessages([$idColumn => __('inventory.invalid_location')]);
        }
    }
}
