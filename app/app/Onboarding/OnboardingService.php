<?php

namespace App\Onboarding;

use App\Services\LocaleService;
use Illuminate\Support\Facades\Lang;
use Skrynya\Laravel\LocalizationData\ReferenceDataReader;
use Skrynya\Laravel\Onboarding\Onboarding;
use Skrynya\Laravel\Onboarding\Services\StepRegistry;

final readonly class OnboardingService
{
    public function __construct(
        private ReferenceDataReader $reader,
        private Onboarding $onboarding,
        private StepRegistry $registry,
        private LocaleService $locales,
        private CatalogPresetReader $catalogPresets,
    ) {}

    /**
     * Build the Inertia data for the configured flow. Null means the installation
     * is no longer available and the visitor should continue to sign in.
     *
     * @return array<string, mixed>|null
     */
    public function pageData(): ?array
    {
        $setup = null;
        if (config('onboarding.enabled')) {
            $status = $this->onboarding->status();
            if ($status['status'] !== 'pending') {
                return null;
            }

            $steps = $status['steps'] ?? [];
            $setup = [
                'revision' => $status['revision'] ?? '',
                'previewUrl' => route('onboarding.preview', absolute: false),
                'completeUrl' => route('onboarding.complete', absolute: false),
                'validateUrls' => array_combine(
                    $steps,
                    array_map(fn (string $step) => route('onboarding.steps.validate', ['step' => $step], absolute: false), $steps),
                ),
            ];
        } else {
            abort_unless(app()->environment(['local', 'testing']), 404);
            $steps = array_keys($this->registry->steps());
        }

        $data = $this->reader->read();
        $copy = [];
        $catalog = [];

        $fallback = Lang::get('onboarding_preview', [], config('app.fallback_locale'));
        foreach ($this->locales->codes() as $locale) {
            $localized = Lang::get('onboarding_preview', [], $locale);
            $copy[$locale] = array_replace_recursive(
                is_array($fallback) ? $fallback : [],
                is_array($localized) ? $localized : [],
            );
            $copy[$locale]['image_crop'] = Lang::get('image_crop', [], $locale);
            $catalog[$locale] = [
                'countries' => $this->options($data['countries'], $locale),
                'currencies' => $this->options($data['currencies'], $locale),
                'groups' => $this->catalogPresets->groups($locale, $steps),
            ];
        }

        return [
            'setup' => $setup,
            'steps' => $steps,
            'initialLocale' => $this->locales->resolve(app()->getLocale()),
            'copy' => $copy,
            'catalog' => $catalog,
        ];
    }

    /**
     * @param  array<array-key,array<string,mixed>>  $records
     * @return list<array{value: string, label: string}>
     */
    private function options(array $records, string $locale): array
    {
        return array_values(array_map(
            fn (array $record): array => [
                'value' => $record['code'],
                'label' => $record['translations'][$locale]['name'] ?? $record['name'],
            ],
            $records,
        ));
    }
}
