<?php

namespace App\Services\Organizations;

use App\Settings\AppearanceSettings;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationDirectory
{
    /** @return LengthAwarePaginator<int, array{id: int, name: string, icon: string|null, logo: string|null, accentColor: string|null, theme: array<array-key,mixed>, qrLogo: string|null, displayName: string, description: string|null, usersCount: int, rolesCount: int}> */
    public function paginate(string $search): LengthAwarePaginator
    {
        return Organization::query()
            ->withCount(['users', 'roles'])
            ->when($search !== '', fn ($query) => $query->whereLike('name', '%'.$search.'%'))
            ->orderBy('name')->orderBy('id')
            ->paginate(24)->withQueryString()
            ->through(fn (Organization $organization) => [
                ...OrganizationPresentation::summary($organization),
                'theme' => AppearanceSettings::organizationTheme($organization)->toExtra(),
                'qrLogo' => OrganizationPresentation::qrLogo($organization),
                'name' => $organization->name,
                'displayName' => $organization->translated_name,
                'description' => $organization->description,
                'usersCount' => $organization->users_count,
                'rolesCount' => $organization->roles_count,
            ]);
    }
}
