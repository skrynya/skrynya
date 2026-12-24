<?php

namespace App\Http\Requests\Organizations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Skrynya\Laravel\Organizations\Models\Organization;

final class StoreOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Organization::class);
    }

    /** @return array<string, list<string|OrganizationLogoRule>> */
    public function rules(): array
    {
        return OrganizationFields::rules();
    }
}
