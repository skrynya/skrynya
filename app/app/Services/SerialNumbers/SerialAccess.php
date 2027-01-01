<?php

namespace App\Services\SerialNumbers;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Relations\InventoryMorphs;
use App\Services\Items\ItemAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class SerialAccess
{
    public function __construct(private ItemAccess $items) {}

    /** @return array{Organization,PermissionSet} */
    public function resolve(Request $request, string $action = 'view'): array
    {
        [$org, $permissions] = $this->items->resolve($request, $action === 'view' ? 'view' : 'edit');
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'serial_numbers', $action), 403);

        return [$org, $permissions];
    }

    /** @return array<string,bool> */
    public static function capabilities(PermissionSet $permissions): array
    {
        $edit = $permissions->allows(PermissionNames::ITEMS_EDIT);

        return [
            'canCreate' => $edit && $permissions->allows(PermissionNames::SERIAL_NUMBERS_CREATE),
            'canEdit' => $edit && $permissions->allows(PermissionNames::SERIAL_NUMBERS_EDIT),
            'canDelete' => $edit && $permissions->allows(PermissionNames::SERIAL_NUMBERS_DELETE),
            'canViewAttributes' => $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW),
        ];
    }

    /** @return list<string> */
    public static function locations(PermissionSet $permissions): array
    {
        return array_values(array_filter(InventoryMorphs::SERIAL_LOCATIONS, fn (string $type) => OrganizationAccessRequirements::allows($permissions, $type.'s') &&
            ($type !== 'shelf' || $permissions->allows(PermissionNames::EQUIPMENTS_VIEW))));
    }
}
