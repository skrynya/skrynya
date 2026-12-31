<?php

namespace App\Services\Stickers;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Stickers\PrintTemplate;
use App\Settings\StickerPaletteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class StickerPdfJob
{
    public function __construct(private StickerPreparation $preparation, private StickerPdfRenderer $renderer) {}

    public function render(Request $request, Organization $org, PermissionSet $permissions): string
    {
        $data = StickerPdfRequest::validate($request);
        $template = $this->template($org, $permissions, $data);
        $settings = $this->settings($data['settings'] ?? []);
        $prepared = $this->preparation->prepare($org, $permissions, $data, api: true, embedImages: true);
        $items = [];
        foreach ($prepared['data'] as $index => $row) {
            $items[] = [...$row, 'copies' => (int) ($data['records'][$index]['copies'] ?? 1)];
        }
        $locale = app()->getLocale();

        return $this->renderer->render([
            'items' => $items,
            'qr' => array_map(fn ($qr) => ['svg' => $qr['svg'], 'dataUri' => ''], $prepared['qr']),
            'images' => (object) $prepared['images'],
            'template' => $template ? PrintTemplateDirectory::row($template) : null,
            'settings' => (object) $settings,
            'palette' => StickerPaletteSettings::effective($org),
            'locale' => $locale,
            'translations' => $this->translations(),
            'print_date' => now()->format($locale === 'uk' ? 'd.m.Y' : 'm/d/Y'),
        ]);
    }

    /** @param array<string,mixed> $data */
    private function template(Organization $org, PermissionSet $permissions, array $data): ?PrintTemplate
    {
        $template = null;
        if (isset($data['template_id'])) {
            abort_unless($permissions->allows(PermissionNames::PRINT_TEMPLATES_VIEW), 403);
            $template = PrintTemplate::query()->forOrganization($org)->findOrFail((int) $data['template_id']);
            foreach ($data['records'] as $record) {
                if (! $template->appliesTo($record['type'])) {
                    throw ValidationException::withMessages(['template_id' => __('stickers.pdf_template_mismatch')]);
                }
            }
        }
        $copies = array_sum(array_map(fn ($row) => (int) ($row['copies'] ?? 1), $data['records']));
        $parts = $template === null ? [] : $template->items_config;
        $multiplier = $parts === [] ? 1 : array_sum(array_map(fn ($part) => max(1, min(50, (int) ($part['copies'] ?? 1))), array_slice($parts, 0, 12)));
        if ($copies * $multiplier > 600) {
            throw ValidationException::withMessages(['records' => __('stickers.pdf_invalid_job')]);
        }

        return $template;
    }

    /**
     * @param  array<string,mixed>  $settings
     * @return array<string,mixed>
     */
    private function settings(array $settings): array
    {
        foreach (['show_ean', 'show_image', 'auto_fill_sheet'] as $key) {
            if (array_key_exists($key, $settings)) {
                $settings[$key] = (bool) $settings[$key];
            }
        }
        if (isset($settings['visible_fields'])) {
            $settings['visible_fields'] = (object) array_map(fn ($value) => (bool) $value, $settings['visible_fields']);
        }
        if (isset($settings['start_offset'])) {
            $settings['start_offset'] = (int) $settings['start_offset'];
        }
        if (isset($settings['skipped_slots'])) {
            $settings['skipped_slots'] = array_map(intval(...), $settings['skipped_slots']);
        }
        if (array_key_exists('custom_footer_note', $settings)) {
            $settings['custom_footer_note'] = (string) ($settings['custom_footer_note'] ?? '');
        }

        return $settings;
    }

    /** @return array<array-key,mixed> */
    private function translations(): array
    {
        $messages = [];
        foreach (['stickers', 'container', 'container_type', 'measurements', 'item', 'serial_number'] as $group) {
            $values = Lang::get($group);
            if (is_array($values)) {
                foreach (Arr::dot($values) as $key => $value) {
                    if (is_string($value)) {
                        $messages[$group.'.'.$key] = $value;
                    }
                }
            }
        }

        return $messages;
    }
}
