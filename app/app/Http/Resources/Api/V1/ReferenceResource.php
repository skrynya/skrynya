<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\SystemSettings\SystemSettingsSection;
use App\Services\SystemSettings\ReferenceFields;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

abstract class ReferenceResource extends EntityResource
{
    abstract protected function section(): SystemSettingsSection;

    /** Only fields belonging to the compact representation. */
    abstract protected function fields(): array;

    public function toArray(Request $request): array
    {
        /** @var Model $row */
        $row = $this->resource;
        $section = $this->section();

        return [
            'id' => (int) $row->getKey(), 'name' => $row->getAttribute('name'), ...$this->fields(),
            ...($this->detail && $section !== SystemSettingsSection::Icons ? [
                'translations' => (object) app(ReferenceFields::class)->translationValues($section, $row),
            ] : []),
        ];
    }
}
