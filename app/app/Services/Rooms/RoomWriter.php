<?php

namespace App\Services\Rooms;

use App\Models\Floor\Floor;
use App\Models\Room\Room;
use App\Services\Inventory\InventoryMedia;
use App\Services\Inventory\InventoryMediaChanges;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;
use Throwable;

final readonly class RoomWriter
{
    public function __construct(private InventoryMedia $media, private RoomFields $fields) {}

    public function save(Organization $organization, array $input, ?int $id = null, bool $partial = false): Room
    {
        $changes = new InventoryMediaChanges($this->media);
        try {
            $room = DB::transaction(function () use ($organization, $input, $id, $partial, $changes): Room {
                $originalInput = $input;
                $room = $id === null ? (new Room)->organization()->associate($organization)
                    : Room::query()->forOrganization($organization)->findOrFail($id);
                if ($partial && $room->exists) {
                    $input = [
                        ...$room->only(['floor_id', 'friendly_name', 'room_number', 'icon', 'url']),
                        ...$input,
                    ];
                }
                $input['icon'] ??= Room::DEFAULT_ICON;
                $floorId = (int) Validator::make($input, ['floor_id' => ['required', new ShortflakeId]])->validate()['floor_id'];
                $previousFloor = $room->exists ? $room->floor_id : null;
                $parents = Floor::query()->forOrganization($organization)->whereKey(array_values(array_unique(array_filter([$floorId, $previousFloor]))))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                $floor = $parents->get($floorId);
                abort_unless($floor instanceof Floor, 404);
                if ($room->exists) {
                    $room = Room::query()->forOrganization($organization)->lockForUpdate()->findOrFail($id);
                    if ($room->floor_id !== $previousFloor) {
                        throw ValidationException::withMessages(['floor_id' => __('room.changed')]);
                    }
                    if ($partial) {
                        // Rebase omitted values on the freshly locked row.
                        $input = [...$room->only(['floor_id', 'friendly_name', 'room_number', 'icon', 'url']), ...$originalInput];
                        $input['icon'] ??= Room::DEFAULT_ICON;
                    }
                }
                if ($room->exists && $room->floor_id !== $floor->id && $room->isInUse()) {
                    throw ValidationException::withMessages(['floor_id' => __('room.move_in_use')]);
                }
                // Validate the existing number on a move and keep the slug unless explicitly changed.
                if (! array_key_exists('room_number', $input)) {
                    $input['room_number'] = $room->room_number;
                }
                $values = Validator::make($input, $this->fields->rules($room, $floorId))->validate();
                $values['url'] = $values['url'] ?? ($room->exists ? $room->url : null) ?? substr(Str::slug($values['friendly_name']) ?: 'room', 0, 210).'-'.Str::lower((string) Str::ulid());
                $room->fill(array_diff_key($values, array_flip([...InventoryMedia::FIELDS, 'translations'])));
                $room->mergeTranslations($values['translations'] ?? []);
                $room->floor()->associate($floor);
                // Serialize default assignment on the parent floor lock.
                if ($room->is_default) {
                    Room::query()->forOrganization($organization)->where('floor_id', $floorId)
                        ->where('is_default', true)->when($room->exists, fn ($query) => $query->whereKeyNot($room->id))
                        ->update(['is_default' => false]);
                }
                $room->save();
                $changes->apply($room, $values);
                $room->save();

                return $room;
            });
        } catch (Throwable $exception) {
            $changes->rollback();
            if ($exception instanceof UniqueConstraintViolationException) {
                $field = match (true) {
                    str_contains($exception->getMessage(), 'rooms_url_unique') => 'url',
                    str_contains($exception->getMessage(), 'rooms_one_default_per_floor') => 'is_default',
                    default => 'room_number',
                };
                throw ValidationException::withMessages([$field => __('room.duplicate')]);
            }

            throw $exception;
        }
        $changes->commit();

        return $room;
    }

    public function delete(Organization $organization, int $id): void
    {
        $room = DB::transaction(function () use ($organization, $id): Room {
            $room = Room::query()->forOrganization($organization)->lockForUpdate()->findOrFail($id);
            if ($room->isInUse()) {
                throw ValidationException::withMessages(['room' => __('room.in_use')]);
            }
            $room->delete();

            return $room;
        });
        $this->media->removeAll($room);
    }
}
