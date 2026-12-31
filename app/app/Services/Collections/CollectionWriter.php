<?php

namespace App\Services\Collections;

use App\Models\Items\ItemCollection;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class CollectionWriter
{
    public function __construct(private CollectionFields $fields, private InventoryMedia $media) {}

    /**
     * @param  array<string,mixed>  $input
     */
    public function save(Organization $org, array $input, ?int $id = null): ItemCollection
    {
        $media = new InventoryMediaChanges($this->media);
        try {
            return $media->transaction(function () use ($org, $input, $id, $media): ItemCollection {
                $row = $id === null ? (new ItemCollection)->organization()->associate($org)
                    : ItemCollection::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
                $data = $this->fields->validate($org, $row, $input);
                $row->fill(Arr::only($data, ['name', 'code', 'description', 'icon', 'color', 'is_active']));
                $row->mergeTranslations($data['translations'] ?? []);
                $row->save();
                $media->apply($row, $data);
                $row->save();

                return $row;
            });
        } catch (UniqueConstraintViolationException $error) {
            throw ValidationException::withMessages(['code' => __('collection.duplicate_code')]);
        }
    }

    public function delete(Organization $org, int $id): void
    {
        $row = DB::transaction(function () use ($org, $id): ItemCollection {
            $row = ItemCollection::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $row->items()->wherePivot('organization_id', $org->id)->detach();
            $row->delete();

            return $row;
        });
        $this->media->removeAll($row);
    }
}
