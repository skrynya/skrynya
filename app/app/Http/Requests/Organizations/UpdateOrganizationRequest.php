<?php

namespace App\Http\Requests\Organizations;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Skrynya\Laravel\Organizations\Models\Organization;

final class UpdateOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        return $organization instanceof Organization && Gate::allows('update', $organization);
    }

    /** @return array<string, list<string|OrganizationLogoRule>> */
    public function rules(): array
    {
        $rules = OrganizationFields::rules();
        if ($this->routeIs('api.v1.*') && $this->isMethod('PATCH')) {
            array_unshift($rules['name'], 'sometimes');
        }

        return $rules;
    }
}
