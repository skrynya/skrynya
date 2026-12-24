<?php

namespace App\Http\Requests\Access;

use Illuminate\Foundation\Http\FormRequest;

final class GrantsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'role_ids' => ['present', 'array', 'list', 'max:1000'],
            'role_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'permission_ids' => ['present', 'array', 'list', 'max:1000'],
            'permission_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            'email' => [$this->routeIs('organization-members.store', 'api.v1.organization-access.members.store') ? 'required' : 'nullable', 'email', 'max:255'],
        ];
    }
}
