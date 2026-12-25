<?php

namespace App\Http\Requests\Access;

use Illuminate\Foundation\Http\FormRequest;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class GrantsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'role_ids' => ['present', 'array', 'list', 'max:1000'],
            'role_ids.*' => ['required', new ShortflakeId, 'distinct'],
            'permission_ids' => ['present', 'array', 'list', 'max:1000'],
            'permission_ids.*' => ['required', new ShortflakeId, 'distinct'],
            'email' => [$this->routeIs('organization-members.store', 'api.v1.organization-access.members.store') ? 'required' : 'nullable', 'email', 'max:255'],
        ];
    }
}
