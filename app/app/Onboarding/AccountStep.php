<?php

namespace App\Onboarding;

use App\Authorization\RoleNames;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Skrynya\Laravel\Onboarding\Contracts\OnboardingStep;
use Skrynya\Laravel\Onboarding\Support\SetupContext;
use Skrynya\Laravel\Permissions\Jobs\SyncPermissionsJob;

final class AccountStep implements OnboardingStep
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly InstallationAccount $installationAccount) {}

    public function key(): string
    {
        return 'account';
    }

    public function rules(): array
    {
        return [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function preview(#[\SensitiveParameter] array $data): array
    {
        return ['create_administrator' => true];
    }

    public function apply(#[\SensitiveParameter] array $data, SetupContext $context): void
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);
        $user->setConnection($context->connection->getName());
        // The installation owner is established by the one-time setup boundary.
        // Ordinary registrations must still verify their email addresses.
        $user->forceFill(['email_verified_at' => now()])->save();

        $db = $context->connection;
        // Synchronize both catalogs inside the installation transaction before granting permissions.
        Bus::dispatchNow(new SyncPermissionsJob($db->getName()));
        $role = Role::on($db->getName())->firstOrCreate(['name' => RoleNames::ADMINISTRATOR, 'guard_name' => 'web']);
        $user->roles()->attach($role->id);
        $role->permissions()->syncWithoutDetaching($db->table('permissions')->where('guard_name', 'web')->pluck('id')->all());
        $context->put('user_id', $user->id);
        $this->installationAccount->remember($user->id);
    }
}
