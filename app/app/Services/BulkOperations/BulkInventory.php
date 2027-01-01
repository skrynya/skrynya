<?php

namespace App\Services\BulkOperations;

use App\Authorization\PermissionSet;
use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Models\Storage\Container;
use App\Models\Storage\Equipment;
use App\Services\Containers\ContainerAccess;
use App\Services\Containers\ContainerDraft;
use App\Services\Containers\ContainerParents;
use App\Services\Containers\ContainerWriter;
use App\Services\Equipment\EquipmentAccess;
use App\Services\Equipment\EquipmentWriter;
use App\Services\Items\ItemAccess;
use App\Services\Items\ItemWriter;
use App\Services\SerialNumbers\SerialAccess;
use App\Services\SerialNumbers\SerialBulkTransfer;
use App\Services\SerialNumbers\SerialFields;
use App\Services\SerialNumbers\SerialWriter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class BulkInventory
{
    public const int LIMIT = 100;

    public function mutate(Request $request, BulkEntity $entity): int
    {
        $delete = $request->isMethod('DELETE');
        $action = $delete ? 'delete' : 'edit';
        [$org, $permissions] = match ($entity) {
            BulkEntity::Items => app(ItemAccess::class)->resolve($request, $action),
            BulkEntity::Containers => app(ContainerAccess::class)->resolve($request, $action),
            BulkEntity::Equipment => app(EquipmentAccess::class)->resolve($request, (int) $request->route('organization'), $action),
            BulkEntity::Serials => app(SerialAccess::class)->resolve($request, $action),
        };
        $data = $request->validate([
            'ids' => ['required', 'array', 'list', 'min:1', 'max:'.self::LIMIT],
            'ids.*' => ['required', new ShortflakeId, 'distinct'],
            'changes' => $delete ? ['prohibited'] : ['required', 'min:1', Rule::array($entity->fields())],
            ...($entity === BulkEntity::Items && ! $delete ? [
                'changes.tags_mode' => ['sometimes', 'required', Rule::in(['append', 'replace'])],
                'changes.tag_ids' => ['present_with:changes.tags_mode', 'array', 'list', 'max:1000'],
                'changes.tag_ids.*' => [new ShortflakeId, 'distinct'],
            ] : []),
            ...($entity === BulkEntity::Equipment && ! $delete ? [
                'changes.equipment_type_id' => ['sometimes', 'required', new ShortflakeId],
                'changes.parent' => ['sometimes', 'required', 'string'],
                'changes.order_type' => ['sometimes', 'required', 'string'],
            ] : []),
            ...($entity === BulkEntity::Serials && ! $delete ? [
                'changes.status' => ['sometimes', 'required', Rule::in(array_column(SerialFields::EDITABLE_STATUSES, 'value'))],
                'changes.item_id' => ['sometimes', 'required', new ShortflakeId],
            ] : []),
        ]);
        $ids = array_map('intval', $data['ids']);
        sort($ids, SORT_NUMERIC);

        DB::transaction(function () use ($org, $permissions, $entity, $ids, $data, $delete): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $model = match ($entity) {
                BulkEntity::Items => Item::class,
                BulkEntity::Containers => Container::class,
                BulkEntity::Equipment => Equipment::class,
                BulkEntity::Serials => SerialNumber::class,
            };
            // Resolve the entire selection before any write, under the same tenant lock.
            abort_unless($model::query()->forOrganization($org)->whereKey($ids)->count() === count($ids), 404);
            foreach ($ids as $id) {
                try {
                    if ($delete) {
                        $this->delete($entity, $org, $permissions, $id);
                    } else {
                        $this->update($entity, $org, $permissions, $id, $data['changes']);
                    }
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages([
                        'ids' => [__('bulk_operations.record_failed', ['id' => $id, 'message' => $error->validator->errors()->first()])],
                    ]);
                }
            }
        });

        if ($delete && $entity === BulkEntity::Items && $request->hasSession()) {
            ContainerDraft::select($request, $org, $ids, false);
        }

        return count($ids);
    }

    /** @param array<string,mixed> $changes */
    private function update(BulkEntity $entity, Organization $org, PermissionSet $permissions, int $id, array $changes): void
    {
        if ($entity === BulkEntity::Items && array_key_exists('tag_ids', $changes)) {
            if (($changes['tags_mode'] ?? 'replace') === 'append') {
                $item = Item::query()->forOrganization($org)->findOrFail($id);
                $changes['tag_ids'] = array_values(array_unique([...$item->tags()->pluck('tags.id')->all(), ...array_map('intval', $changes['tag_ids'])]));
            }
            unset($changes['tags_mode']);
        }

        if ($entity === BulkEntity::Containers && array_key_exists('parent', $changes)) {
            $container = Container::query()->forOrganization($org)->findOrFail($id);
            abort_if(ContainerParents::current($container) !== null && ContainerParents::visibleCurrent($container, $permissions) === null, 403);
        }

        if ($entity === BulkEntity::Serials && array_key_exists('item_id', $changes)) {
            app(SerialBulkTransfer::class)->move($org, $id, (int) $changes['item_id']);
            unset($changes['item_id']);
            if ($changes === []) {
                return;
            }
        }

        match ($entity) {
            BulkEntity::Items => app(ItemWriter::class)->save($org, $permissions, $changes, $id),
            BulkEntity::Containers => app(ContainerWriter::class)->save($org, $permissions, $changes, $id),
            BulkEntity::Equipment => app(EquipmentWriter::class)->save($org, $permissions, $changes, $id),
            BulkEntity::Serials => app(SerialWriter::class)->save($org, $permissions, $changes, $id),
        };
    }

    private function delete(BulkEntity $entity, Organization $org, PermissionSet $permissions, int $id): void
    {
        match ($entity) {
            BulkEntity::Items => app(ItemWriter::class)->delete($org, $id),
            BulkEntity::Containers => app(ContainerWriter::class)->delete($org, $id),
            BulkEntity::Equipment => app(EquipmentWriter::class)->delete($org, $id),
            BulkEntity::Serials => app(SerialWriter::class)->delete($org, $permissions, $id),
        };
    }
}
