<?php

namespace App\Http\Requests\Access;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

final class CreateUserRequest extends FormRequest
{
    use PasswordValidationRules, ProfileValidationRules;

    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->hasGlobalPermission('users.create');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...$this->profileRules(), 'password' => $this->passwordRules()];
    }
}
