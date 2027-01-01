<?php

namespace App\Services\Containers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Storage\Container;
use App\Models\Storage\ContainerType;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class ContainerWriter
{
    private const FIELDS = ['friendly_name', 'code', 'order_number', 'is_active', 'dimension'];

    public function __construct(private ContainerFields $fields, private ContainerContents $contents, private InventoryMedia $media) {}

    /** @param array<string, mixed> $input */
    public function save(Organization $org, PermissionSet $permissions, array $input, ?int $id = null): Container
    {
        $changes = new InventoryMediaChanges($this->media);

        return $changes->transaction(fn () => $this->persist($org, $permissions, $input, $id, $changes));
    }

    /** @param array<string, mixed> $input */
    private function persist(Organization $org, PermissionSet $permissions, array $input, ?int $id, InventoryMediaChanges $changes): Container
    {
        $container = $this->locked($org, $id);
        $values = $this->fields->validate($container, $org, $input);
        $values['code'] = $values['code'] ?? ($container->exists ? $container->code : 'BOX-'.Str::upper((string) Str::ulid()));
        $container->fill(Arr::only($values, self::FIELDS));

        if (array_key_exists('container_type_id', $values)) {
            $this->applyType($container, $org, $permissions, $values['container_type_id'] === null ? null : (int) $values['container_type_id']);
        }
        if (array_key_exists('parent', $values)) {
            ContainerParents::apply($container, $org, $permissions, $values['parent']);
        }
        $container->mergeTranslations($values['translations'] ?? []);
        $container->save();

        $changes->apply($container, $values);
        if ($container->isDirty()) {
            $container->save();
        }

        if (! empty($values['contents'])) {
            abort_unless($permissions->allows($id === null ? PermissionNames::CONTAINERS_CREATE : PermissionNames::CONTAINERS_EDIT), 403);
            $this->contents->add($org, $permissions, $container, $values['contents']);
        }

        return $container;
    }

    private function applyType(Container $container, Organization $org, PermissionSet $permissions, ?int $typeId): void
    {
        abort_unless($permissions->allows(PermissionNames::CONTAINER_TYPES_VIEW), 403);
        $type = $typeId === null ? null : ContainerType::query()->forOrganization($org)->find($typeId);
        if ($typeId !== null && ($type === null || (! $type->is_active && $container->container_type_id !== $type->id))) {
            throw ValidationException::withMessages(['container_type_id' => __('container.invalid_type')]);
        }
        $container->containerType()->associate($type);
        $container->container_type = $type->code ?? 'box';
    }

    /** Serialize hierarchy and placement writes using the same organization lock. */
    private function locked(Organization $org, ?int $id): Container
    {
        $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();

        return $id === null
            ? (new Container)->organization()->associate($org)
            : Container::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
    }

    public function delete(Organization $org, int $id): void
    {
        $container = DB::transaction(function () use ($org, $id): Container {
            $container = $this->locked($org, $id);
            if ($container->isInUse()) {
                throw ValidationException::withMessages(['container' => __('container.in_use')]);
            }
            $container->delete();

            return $container;
        });
        DB::afterCommit(fn () => $this->media->removeAll($container));
    }
}
