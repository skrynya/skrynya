<?php

namespace App\Http\Requests\Organizations;

use App\Services\Organizations\OrganizationLogo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class OrganizationLogoRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || OrganizationLogo::normalize($value) === null) {
            $fail('organizations.invalid_logo')->translate();
        }
    }
}
