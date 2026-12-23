<?php

namespace App\Onboarding;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Skrynya\Laravel\Onboarding\Contracts\OnboardingStep;
use Skrynya\Laravel\Onboarding\Support\SetupContext;
use Skrynya\Laravel\Shortflake\Shortflake;

final class AccountStep implements OnboardingStep
{
    use PasswordValidationRules, ProfileValidationRules;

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
        $role = $db->table('roles')->where('name', 'administrator')->where('guard_name', 'web')->value('id');
        if ($role === null) {
            $role = app(Shortflake::class)->next();
            $db->table('roles')->insert(['id' => $role, 'name' => 'administrator', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        }
        $db->table('model_has_roles')->insert(['role_id' => $role, 'model_id' => $user->id, 'model_type' => $user->getMorphClass()]);
        foreach ($db->table('permissions')->where('guard_name', 'web')->pluck('id') as $permission) {
            $db->table('role_has_permissions')->insertOrIgnore(['role_id' => $role, 'permission_id' => $permission]);
        }
        $context->put('user_id', $user->id);
    }
}
