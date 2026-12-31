<?php

namespace App\Services\Floors;

use App\Models\Floor\Floor;
use App\Services\LocaleService;

final readonly class FloorTranslations
{
    public function __construct(private LocaleService $locales) {}

    /** @return array<array-key,mixed> */
    public function fields(): array
    {
        return array_map(fn (string $locale) => [
            'locale' => $locale, 'key' => 'display_label', 'label' => __('location.floor_label'), 'max' => 100,
        ], $this->locales->codes());
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $rules = ['translations' => ['sometimes', 'array:'.implode(',', $this->locales->codes())]];
        foreach ($this->locales->codes() as $locale) {
            $rules['translations.'.$locale] = ['sometimes', 'array:display_label'];
            $rules['translations.'.$locale.'.display_label'] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    /** @return array<string,mixed> */
    public function values(Floor $floor): array
    {
        $translations = [];
        foreach ($this->locales->codes() as $locale) {
            $value = $floor->getTranslation('display_label', $locale, useFallback: false);
            $translations[$locale] = ['display_label' => is_string($value) ? $value : null];
        }

        return $translations;
    }
}
