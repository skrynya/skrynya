<?php

namespace App\Services\SerialNumbers;

use App\Authorization\PermissionSet;
use App\Enums\Items\CustomAttributeType;
use App\Enums\Items\SerialNumberStatus;
use App\Models\Items\CustomAttribute;
use App\Models\Items\SerialNumber;
use App\Models\Relations\InventoryMorphs;
use App\Services\Inventory\InventoryIcons;
use App\Services\Items\ItemAttributeDisplay;
use App\Services\Items\ItemReferences;
use Illuminate\Database\Eloquent\Collection;
use Skrynya\Laravel\Organizations\Models\Organization;

final class SerialPresentation
{
    public static function icon(SerialNumberStatus $status): string
    {
        return match ($status) {
            SerialNumberStatus::AVAILABLE => 'check',
            SerialNumberStatus::ATTACHED => 'map-pin',
            SerialNumberStatus::BUNDLED => 'boxes',
            SerialNumberStatus::MAINTENANCE => 'wrench',
            SerialNumberStatus::RETIRED => 'archive',
        };
    }

    /** @param Collection<int,SerialNumber> $rows
     * @return array<string,array{label:string,icon:string}>
     */
    public static function locations(Organization $org, PermissionSet $permissions, Collection $rows): array
    {
        $locations = [];
        foreach (SerialAccess::locations($permissions) as $type) {
            $ids = $rows->where('location_type', $type)->pluck('location_id')->filter()->unique()->all();
            if ($ids === []) {
                continue;
            }
            $model = InventoryMorphs::MAP[$type];
            $query = $model::query()->where('organization_id', $org->id)->whereKey($ids);
            if ($type === 'shelf') {
                $query->with('equipmentSection');
            }
            foreach ($query->get() as $target) {
                $name = $target->getAttribute('translated_friendly_name') ?: $target->getAttribute('translated_name') ?: $target->getAttribute('display_name') ?: $target->getAttribute('name') ?: '#'.$target->getKey();
                $locations[$type.':'.$target->getKey()] = ['label' => __('serial_number.location_'.$type).' · '.$name, 'icon' => InventoryIcons::for($type)];
            }
        }

        return $locations;
    }

    /** @param Collection<int,CustomAttribute> $definitions
     * @param  array<string,mixed>  $extra
     * @return list<array<string,mixed>>
     */
    public static function attributes(Collection $definitions, array $extra): array
    {
        $countries = $definitions->contains('type', CustomAttributeType::COUNTRY) ? array_column(ItemReferences::countryOptions(), 'label', 'flag') : [];
        $currencies = $definitions->contains('type', CustomAttributeType::CURRENCY) ? array_column(ItemReferences::currencyOptions(), 'label', 'value') : [];

        return array_values($definitions->map(function (CustomAttribute $definition) use ($extra, $countries, $currencies): array {
            $value = $extra[$definition->code];
            $label = ItemAttributeDisplay::label($definition, $value, $countries, $currencies);
            $choices = ItemAttributeDisplay::decoratedChoices($definition, $value);

            return ['code' => $definition->code, 'name' => $definition->translated_name, 'icon' => $definition->icon, 'value' => $value,
                ...($label === null ? [] : ['displayValue' => $label]),
                ...($choices === [] ? [] : ['displayOptions' => $choices]),
                ...($definition->type === CustomAttributeType::COUNTRY && is_string($value) && isset($countries[$value]) ? ['flag' => $value] : [])];
        })->all());
    }
}
