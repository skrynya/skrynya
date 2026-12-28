<?php

namespace App\Services\Items;

use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\Item;
use App\Models\Items\ItemBundleInstance;
use App\Models\Items\SerialNumber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemBundleInstances
{
    public const MAX_SERIALS = 1000;

    /** @param Builder<SerialNumber> $query
     * @return Builder<SerialNumber>
     */
    public static function available(Builder $query): Builder
    {
        return self::unallocated($query)->available();
    }

    /**
     * @param  Builder<SerialNumber>  $query
     * @return Builder<SerialNumber>
     */
    private static function unallocated(Builder $query): Builder
    {
        $query->whereNull('location_id')->whereNull('location_type')
            ->whereNotExists(fn ($ownership) => $ownership->from('serial_number_person_ownerships')
                ->whereColumn('serial_number_id', 'serial_numbers.id')->whereNotNull('person_id'));

        // Legacy inventory can contain pivot-only allocations without location metadata.
        foreach (ItemStock::PLACEMENTS as $relation) {
            $table = (new Item)->{$relation}()->getTable();
            $query->whereNotExists(fn ($placement) => $placement->from($table)->whereColumn('serial_number_id', 'serial_numbers.id'));
        }

        return $query;
    }

    /** @return Builder<ItemBundleInstance> */
    public static function query(Organization $org, Item $bundle): Builder
    {
        return ItemBundleInstance::query()->forOrganization($org)->whereBelongsTo($bundle, 'bundle');
    }

    public static function legacyPlacement(Item $bundle): bool
    {
        if ($bundle->rooms()->wherePivotNull('bundle_instance_id')->exists()) {
            return true;
        }
        foreach (ItemStock::PLACEMENTS as $relation) {
            if ($relation === 'storageContainers' ? $bundle->storageContainers()->wherePivotNull('bundle_instance_id')->exists() : ($relation !== 'rooms' && $bundle->{$relation}()->exists())) {
                return true;
            }
        }

        return DB::table('item_person_allocations')->where('item_id', $bundle->id)->where('organization_id', $bundle->organization_id)->exists();
    }

    /**
     * @param  array<int,int>  $required
     * @param  list<int>  $ids
     */
    public static function assemble(Organization $org, Item $bundle, array $required, array $ids): void
    {
        if (count($ids) !== array_sum($required) || count(array_unique($ids)) !== count($ids)) {
            self::invalid('serial_ids', 'bundle_serial_required');
        }
        $serials = self::available(SerialNumber::query())->forOrganization($org)->whereKey($ids)
            ->whereIn('item_id', array_keys($required))->orderBy('id')->lockForUpdate()->get();
        self::validateIdentities($serials, $required, 'serial_ids');
        $instance = (new ItemBundleInstance)->organization()->associate($org);
        $instance->bundle()->associate($bundle);
        $instance->save();
        $updates = ['status' => SerialNumberStatus::BUNDLED->value, 'bundle_instance_id' => $instance->id, 'updated_at' => now()];
        if (auth()->id() !== null) {
            $updates['updated_by_id'] = auth()->id();
        }
        SerialNumber::query()->forOrganization($org)->whereKey($ids)->update($updates);
    }

    /** @param array<int,int> $required */
    public static function disassemble(Organization $org, Item $bundle, array $required, int $instanceId): void
    {
        $instance = self::query($org, $bundle)->withExists(['rooms as placed', 'containers as placed_in_container'])->lockForUpdate()->find($instanceId);
        if ($instance === null || $instance->getAttribute('placed') || $instance->getAttribute('placed_in_container')) {
            self::invalid('instance_id', 'bundle_instance_invalid');
        }
        $serials = self::unallocated(SerialNumber::query())->forOrganization($org)->where('bundle_instance_id', $instanceId)
            ->where('status', SerialNumberStatus::BUNDLED->value)->orderBy('id')->lockForUpdate()->get();
        self::validateIdentities($serials, $required, 'instance_id');
        $updates = ['status' => SerialNumberStatus::AVAILABLE->value, 'bundle_instance_id' => null, 'updated_at' => now()];
        if (auth()->id() !== null) {
            $updates['updated_by_id'] = auth()->id();
        }
        SerialNumber::query()->forOrganization($org)->where('bundle_instance_id', $instanceId)->update($updates);
        $instance->delete();
    }

    /** @param Collection<int, SerialNumber> $serials
     * @param  array<int,int>  $required
     */
    private static function validateIdentities(Collection $serials, array $required, string $field): void
    {
        $found = $serials->countBy(fn (SerialNumber $serial) => $serial->item_id)->sortKeys()->all();
        ksort($required);
        if ($found !== $required) {
            self::invalid($field, 'bundle_serial_unavailable');
        }
    }

    /** @return array{instances:list<array{id:int,placed:bool,serials:list<array{id:int,item_id:int,serial_number:string}>}>,has_more_instances:bool} */
    public static function detail(Organization $org, Item $bundle, bool $canViewSerials): array
    {
        $query = self::query($org, $bundle)->withExists(['rooms as placed', 'containers as placed_in_container'])->orderBy('placed')->orderBy('placed_in_container')->orderBy('id');
        if ($canViewSerials) {
            $query->with(['serialNumbers' => fn ($serials) => $serials->orderBy('item_id')->orderBy('id')]);
        }
        $rows = $query->limit(101)->get();
        $instances = [];
        foreach ($rows->take(100) as $row) {
            $serials = [];
            if ($canViewSerials) {
                foreach ($row->serialNumbers as $serial) {
                    $serials[] = ['id' => $serial->id, 'item_id' => $serial->item_id, 'serial_number' => $serial->serial_number];
                }
            }
            $instances[] = ['id' => $row->id, 'placed' => (bool) ($row->getAttribute('placed') || $row->getAttribute('placed_in_container')), 'serials' => $serials];
        }

        return ['instances' => $instances, 'has_more_instances' => $rows->count() > 100];
    }

    private static function invalid(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('item.'.$key)]);
    }
}
