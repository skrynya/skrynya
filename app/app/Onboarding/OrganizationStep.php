<?php

namespace App\Onboarding;

use App\Http\Requests\Organizations\OrganizationFields;
use App\Models\User;
use App\Services\LocaleService;
use App\Services\Organizations\OrganizationWriter;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Onboarding\Contracts\OnboardingStep;
use Skrynya\Laravel\Onboarding\Support\SetupContext;

final class OrganizationStep implements OnboardingStep
{
    public function key(): string
    {
        return 'organization';
    }

    public function rules(): array
    {
        return [
            ...OrganizationFields::rules(),
            'locale' => ['required', Rule::in(app(LocaleService::class)->codes())],
        ];
    }

    public function preview(#[\SensitiveParameter] array $data): array
    {
        return [
            'create_organization' => true,
            'locale' => $data['locale'],
            'icon' => $data['icon'] ?? null,
            'has_logo' => isset($data['logo']),
            'has_qr_logo' => isset($data['qr_logo']),
        ];
    }

    public function apply(#[\SensitiveParameter] array $data, SetupContext $context): void
    {
        $connection = $context->connection;
        $id = $context->get('user_id');
        if (! is_int($id)) {
            throw new \LogicException('An installation account is required.');
        }
        $user = User::on($connection->getName())->findOrFail($id);
        $organization = app(OrganizationWriter::class)->create($user, $data);
        $user->setExtraKey('locale', $data['locale'])->save();
        $context->put('organization_id', $organization->id);
    }
}
