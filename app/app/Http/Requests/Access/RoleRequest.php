<?php

namespace App\Http\Requests\Access;

use Illuminate\Foundation\Http\FormRequest;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class RoleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'icon' => ['nullable', 'string', 'max:128', 'regex:/^[a-z0-9][a-z0-9-]*(?::[a-z0-9][a-z0-9-]*)?$/D'],
            'name' => ['required', 'string', 'max:255'],
            'permission_ids' => ['present', 'array', 'max:1000', 'list'],
            'permission_ids.*' => ['required', new ShortflakeId, 'distinct'],
        ];
    }
}
