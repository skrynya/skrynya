<?php

namespace App\Services\Organizations;

use App\Authorization\RoleNames;
use App\Models\User;
use App\Settings\AppearanceSettings;
use Illuminate\Support\Facades\DB;
use LogicException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;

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
            $role = $organization->roles()->create(['name' => RoleNames::OWNER, 'guard_name' => 'web']);
            $connection->table('organization_role_user')->insert([
                'organization_id' => $organization->id,
                'user_id' => $owner->id,
                'organization_role_id' => $role->id,
            ]);
            $role->permissions()->attach(OrganizationPermission::on($connection->getName())->where('guard_name', 'web')->pluck('id')->all());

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
        if (array_key_exists('theme', $data)) {
            $theme = AppearanceSettings::organizationTheme($organization)->patch($data['theme']);
            $organization->setExtraKey('theme', $theme->toExtra());
            $organization->setExtraKey('accent_color', null);
        } elseif (array_key_exists('accent_color', $data)) {
            $accent = AppearanceSettings::accent($data['accent_color']);
            if ($organization->getExtraKey('theme') !== null) {
                $organization->setExtraKey('theme', AppearanceSettings::organizationTheme($organization)->withAccent($accent)->toExtra());
            }
            $organization->setExtraKey('accent_color', $accent);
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
