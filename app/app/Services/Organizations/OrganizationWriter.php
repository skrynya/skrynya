<?php

namespace App\Services\Organizations;

use App\Models\User;
use App\Settings\AppearanceSettings;
use Illuminate\Support\Facades\DB;
use LogicException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

final class OrganizationWriter
{
    /** @param array<string, mixed> $data */
    public function create(User $owner, array $data): Organization
    {
        $connection = DB::connection($owner->getConnectionName());

        return $connection->transaction(function () use ($connection, $owner, $data): Organization {
            $organization = new Organization;
            $organization->setConnection($connection->getName());
            $this->update($organization, $data);

            $organization->users()->attach($owner->id);
            $role = new OrganizationRole(['name' => 'Owner', 'guard_name' => 'web']);
            $role->setConnection($connection->getName());
            $role->forceFill(['organization_id' => $organization->id])->save();
            $connection->table('organization_role_user')->insert([
                'organization_id' => $organization->id,
                'user_id' => $owner->id,
                'organization_role_id' => $role->id,
            ]);
            $role->permissions()->attach($connection->table('organization_permissions')->where('guard_name', 'web')->pluck('id')->all());

            return $organization;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Organization $organization, array $data): void
    {
        $organization->fill(array_intersect_key($data, array_flip(['name', 'description'])));
        if (array_key_exists('icon', $data)) {
            $organization->setExtraKey('icon', $data['icon']);
        }
        if (array_key_exists('accent_color', $data)) {
            $organization->setExtraKey('accent_color', AppearanceSettings::accent($data['accent_color']));
        }
        foreach (['logo', 'qr_logo'] as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $logo = isset($data[$key]) ? OrganizationLogo::normalize($data[$key]) : null;
            if (isset($data[$key]) && $logo === null) {
                throw new LogicException('Validated organization logo could not be normalized.');
            }
            $organization->setExtraKey($key, $logo);
        }
        $organization->save();
    }
}
