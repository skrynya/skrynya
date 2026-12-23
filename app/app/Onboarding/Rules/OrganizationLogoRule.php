<?php

namespace App\Onboarding\Rules;

use App\Onboarding\Images\OrganizationLogo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class OrganizationLogoRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || OrganizationLogo::normalize($value) === null) {
            $fail('laravel-onboarding::messages.invalid_input')->translate();
        }
    }
}
