<?php

namespace App\Http\Requests\Search;

use App\Http\Responses\ApiPagination;
use App\Services\Search\SearchEntities;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class GlobalSearchRequest extends FormRequest
{
    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', 'string', Rule::in(['items', ...array_keys(SearchEntities::all())])],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }

    public function term(): string
    {
        return trim($this->validated('q') ?? '');
    }

    public function entityType(): ?string
    {
        return $this->validated('type');
    }

    public function page(): int
    {
        return (int) ($this->validated('page') ?? 1);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? ApiPagination::DEFAULT_SIZE);
    }
}
