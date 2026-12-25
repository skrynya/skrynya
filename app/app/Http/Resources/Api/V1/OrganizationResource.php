<?php

namespace App\Http\Resources\Api\V1;

use App\Services\Organizations\OrganizationPresentation;
use App\Settings\AppearanceSettings;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

/** The organization model is owned by the installed package. */
final class OrganizationResource extends EntityResource
{
    public function toArray(Request $request): array
    {
        /** @var Organization $organization */
        $organization = $this->resource;

        return [
            'id' => $organization->id, 'name' => $organization->name, 'translated_name' => $organization->translated_name,
            'icon' => $organization->getExtraKey('icon'),
            'logo' => $this->url($organization, 'logo'),
            'accent_color' => AppearanceSettings::organizationTheme($organization)->light->accent,
            ...($this->detail ? ['description' => $organization->description, 'translated_description' => $organization->translated_description, 'qr_logo' => $this->url($organization, 'qr_logo'), 'theme' => AppearanceSettings::organizationTheme($organization)->toExtra()] : []),
        ];
    }

    private function url(Organization $organization, string $field): ?string
    {
        $value = OrganizationPresentation::image($organization, $field);

        return $value === null ? null : route('api.v1.organizations.media', ['organization' => $organization->id, 'field' => $field, 'v' => substr(hash('sha256', $value), 0, 12)], absolute: false);
    }
}
