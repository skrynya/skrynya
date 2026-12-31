<?php

namespace App\Services\Vehicles;

use App\Models\General\Person;
use App\Models\Items\Brand;
use App\Models\Room\Room;
use App\Models\Storage\Vehicle;
use App\Services\Inventory\InventoryMedia;
use Illuminate\Database\Eloquent\Builder;
use Skrynya\Laravel\Organizations\Models\Organization;

final class VehicleRelations
{
    public const array KEYS = [
        'brand_id' => ['brand', 'canViewBrands', Brand::class],
        'room_id' => ['room', 'canViewRooms', Room::class],
        'owner_person_id' => ['ownerPerson', 'canViewOwners', Person::class],
    ];

    /**
     * @param  Builder<Vehicle>  $query
     * @param  array<string,bool>  $caps
     * @return Builder<Vehicle>
     */
    public static function eager(Builder $query, array $caps): Builder
    {
        foreach (self::KEYS as [$name, $cap]) {
            if ($caps[$cap]) {
                $query->with(match ($name) {
                    'brand' => 'brand:id,name,icon,translations',
                    'room' => 'room:id,friendly_name,icon,translations',
                    'ownerPerson' => 'ownerPerson:id,first_name,last_name,middle_name,translations',
                });
            }
        }

        return $query;
    }

    /**
     * @param  array<string,bool>  $caps
     * @return array<string,array<int,array{value:int,label:string,icon:string,image:?string}>>
     */
    public static function choices(Organization $org, array $caps): array
    {
        $choices = [];
        $media = app(InventoryMedia::class);
        if ($caps['canViewBrands']) {
            $choices['brand_id'] = Brand::query()->forOrganization($org)->orderByTranslation('name')->orderBy('id')->get(['id', 'organization_id', 'name', 'icon', 'image', 'translations'])->map(fn (Brand $row) => ['value' => $row->id, 'label' => $row->translated_name, 'icon' => $row->icon ?: 'award', 'image' => $media->url($row, 'image')])->all();
        }
        if ($caps['canViewRooms']) {
            $choices['room_id'] = Room::query()->forOrganization($org)->with('floor:id,location_id,floor_number,display_label,translations', 'floor.location:id,name,translations')->orderByTranslation('friendly_name')->orderBy('id')->get(['id', 'organization_id', 'floor_id', 'friendly_name', 'icon', 'image', 'translations'])->map(fn (Room $row) => ['value' => $row->id, 'label' => implode(' · ', [$row->floor->location->translated_name, $row->floor->name, $row->translated_friendly_name]), 'icon' => $row->icon ?: 'door-open', 'image' => $media->url($row, 'image')])->all();
        }
        if ($caps['canViewOwners']) {
            $choices['owner_person_id'] = Person::query()->forOrganization($org)->with('directoryPhoto')->orderBy('last_name')->orderBy('first_name')->orderBy('id')->get(['id', 'organization_id', 'first_name', 'last_name', 'middle_name', 'image', 'translations'])->map(fn (Person $row) => ['value' => $row->id, 'label' => $row->display_name, 'icon' => 'user-round', 'image' => $media->url($row, 'image')])->all();
        }

        return $choices;
    }
}
