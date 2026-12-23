<?php

namespace App\Onboarding;

use App\Models\User;
use App\Onboarding\Images\OrganizationLogo;
use App\Onboarding\Rules\OrganizationLogoRule;
use App\Services\LocaleService;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Onboarding\Contracts\OnboardingStep;
use Skrynya\Laravel\Onboarding\Support\SetupContext;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

final class OrganizationStep implements OnboardingStep
{
    public function key(): string
    {
        return 'organization';
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['required', Rule::in(app(LocaleService::class)->codes())],
            'icon' => ['nullable', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'logo' => ['nullable', 'string', 'max:174800', new OrganizationLogoRule],
        ];
    }

    public function preview(#[\SensitiveParameter] array $data): array
    {
        return [
            'create_organization' => true,
            'locale' => $data['locale'],
            'icon' => $data['icon'] ?? null,
            'has_logo' => isset($data['logo']),
        ];
    }

    public function apply(#[\SensitiveParameter] array $data, SetupContext $context): void
    {
        $connection = $context->connection;
        $user = User::on($connection->getName())->findOrFail($context->get('user_id'));
        $organization = Organization::on($connection->getName())->create(['name' => $data['name']]);
        if (isset($data['icon'])) {
            $organization->setExtraKey('icon', $data['icon']);
        }
        if (isset($data['logo'])) {
            $logo = OrganizationLogo::normalize($data['logo']);
            if ($logo === null) {
                throw new \LogicException('Validated organization logo could not be normalized.');
            }
            $organization->setExtraKey('logo', $logo);
        }
        $organization->save();
        $organization->users()->attach($user->id);
        $role = new OrganizationRole(['name' => 'Owner', 'guard_name' => 'web']);
        $role->setConnection($connection->getName());
        $role->forceFill(['organization_id' => $organization->id])->save();
        $connection->table('organization_role_user')->insert([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'organization_role_id' => $role->id,
        ]);
        $role->permissions()->attach($connection->table('organization_permissions')->where('guard_name', 'web')->pluck('id')->all());
        $user->setExtraKey('locale', $data['locale'])->save();
        $context->put('organization_id', $organization->id);
    }
}
