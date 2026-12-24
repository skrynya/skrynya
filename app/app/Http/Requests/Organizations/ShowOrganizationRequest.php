<?php

namespace App\Http\Requests\Organizations;

use App\Enums\Organizations\OrganizationTab;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ShowOrganizationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        return $this->user() instanceof User && $organization instanceof Organization && Gate::allows('view', $organization);
    }

    /** @return array<string, list<string|Enum>> */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', Rule::enum(OrganizationTab::class)],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function viewer(): User
    {
        $viewer = $this->user();
        abort_unless($viewer instanceof User, 403);

        return $viewer;
    }

    public function tab(): OrganizationTab
    {
        return OrganizationTab::from($this->validated('tab') ?? OrganizationTab::Overview->value);
    }

    public function search(): string
    {
        return (string) ($this->validated('search') ?? '');
    }
}
