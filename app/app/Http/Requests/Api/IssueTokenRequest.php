<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

final class IssueTokenRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:1024'],
            'device_name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'digits:6', 'prohibits:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:128', 'prohibits:code'],
        ];
    }

    /** @return array{email: string, password: string, device_name: string, code: string|null, recovery_code: string|null} */
    public function credentials(): array
    {
        $validated = $this->safe();

        return [
            'email' => $validated->string('email', strict: true)->toString(),
            'password' => $validated->string('password', strict: true)->toString(),
            'device_name' => $validated->string('device_name', strict: true)->toString(),
            'code' => $validated->filled('code') ? $validated->string('code', strict: true)->toString() : null,
            'recovery_code' => $validated->filled('recovery_code') ? $validated->string('recovery_code', strict: true)->toString() : null,
        ];
    }
}
