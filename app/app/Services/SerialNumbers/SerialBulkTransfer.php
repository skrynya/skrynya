<?php

namespace App\Services\SerialNumbers;

use App\Models\Items\Item;
use App\Models\Items\SerialNumber;
use App\Services\Items\ItemStock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

/** Move an unplaced physical serial without recreating it or losing its metadata. */
final class SerialBulkTransfer
{
    /** The caller holds the organization lock and an enclosing transaction. */
    public function move(Organization $org, int $serialId, int $itemId): void
    {
        $serial = SerialNumber::query()->forOrganization($org)->lockForUpdate()->findOrFail($serialId);
        if ($serial->item_id === $itemId) {
            return;
        }

        $items = Item::query()->forOrganization($org)->whereKey([$serial->item_id, $itemId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $source = $items->get($serial->item_id);
        $target = $items->get($itemId);
        if (! $source || ! $target || ! $source->itemType?->requires_serial_number || ! $target->itemType?->requires_serial_number
            || $serial->is_attached || ! in_array($serial->status, SerialFields::EDITABLE_STATUSES, true)
            || DB::table('serial_number_person_ownerships')->where('serial_number_id', $serialId)->exists()) {
            $this->invalid();
        }
        foreach (ItemStock::PLACEMENTS as $relation) {
            if ($source->{$relation}()->wherePivot('serial_number_id', $serialId)->exists()) {
                $this->invalid();
            }
        }
        $sourceQuantity = (string) ($source->serialNumbers()->whereNull('bundle_instance_id')->count() - 1);
        $targetQuantity = (string) ($target->serialNumbers()->whereNull('bundle_instance_id')->count() + 1);
        if (bccomp($sourceQuantity, ItemStock::allocated($source), 4) < 0 || bccomp($targetQuantity, ItemStock::allocated($target), 4) < 0) {
            $this->invalid();
        }

        $serial->item()->associate($target);
        $serial->save();
        $this->stock($source, $sourceQuantity);
        $this->stock($target, $targetQuantity);
    }

    /** @param numeric-string $quantity */
    private function stock(Item $item, string $quantity): void
    {
        $item->total_quantity = $quantity;
        $item->save();
    }

    private function invalid(): never
    {
        throw ValidationException::withMessages(['item_id' => __('bulk_operations.serial_transfer_invalid')]);
    }
}
