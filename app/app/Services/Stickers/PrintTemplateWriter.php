<?php

namespace App\Services\Stickers;

use App\Models\Stickers\PrintTemplate;
use App\Settings\StickerPaletteSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;

final class PrintTemplateWriter
{
    /** @param array<string,mixed> $input */
    public function save(Organization $org, array $input, ?int $id = null): PrintTemplate
    {
        $data = PrintTemplateFields::validate($input);

        return DB::transaction(function () use ($org, $data, $id): PrintTemplate {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = $id === null ? (new PrintTemplate)->organization()->associate($org) : PrintTemplate::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            abort_if($row->is_system, 403);
            $row->fill(Arr::only($data, ['name', 'description', 'entity_types', 'is_default']));
            foreach (Arr::only($data, ['printer_type', 'sheet_template', 'thermal_roll_size', 'color_schema', 'barcode_type', 'options', 'items_config']) as $key => $value) {
                $row->setExtraKey($key, $value);
            }
            if ($row->is_default) {
                $this->clearDefaults($org, $row->entity_types, $id);
            }
            $row->save();

            return $row;
        });
    }

    /**
     * The palette is the only editable part of a protected system template.
     *
     * @param  array<string,mixed>  $colors
     */
    public function updatePalette(Organization $org, int $id, array $colors): void
    {
        DB::transaction(function () use ($org, $id, $colors): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = PrintTemplate::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $options = $row->options;
            $options['accent_colors'] = StickerPaletteSettings::normalize($colors);
            $row->setExtraKey('options', $options)->save();
        });
    }

    public function duplicate(Organization $org, int $id): PrintTemplate
    {
        return DB::transaction(function () use ($org, $id): PrintTemplate {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $source = PrintTemplate::query()->forOrganization($org)->findOrFail($id);
            $copy = $source->replicate(['id', 'created_by_id', 'updated_by_id']);
            $copy->name = mb_substr($source->translated_name, 0, 235).' ('.__('stickers.copy').')';
            $copy->translations = null;
            $copy->is_system = false;
            $copy->is_default = false;
            $copy->save();

            return $copy;
        });
    }

    public function makeDefault(Organization $org, int $id): void
    {
        DB::transaction(function () use ($org, $id): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = PrintTemplate::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            $this->clearDefaults($org, $row->entity_types ?: ['all'], $id);
            $row->update(['is_default' => true]);
        });
    }

    public function delete(Organization $org, int $id): void
    {
        DB::transaction(function () use ($org, $id): void {
            $org->newQuery()->whereKey($org->id)->lockForUpdate()->firstOrFail();
            $row = PrintTemplate::query()->forOrganization($org)->lockForUpdate()->findOrFail($id);
            abort_if($row->is_system, 403);
            $row->delete();
        });
    }

    /** @param list<string> $types */
    private function clearDefaults(Organization $org, array $types, ?int $except): void
    {
        $query = PrintTemplate::query()->forOrganization($org)->where('is_default', true)->when($except !== null, fn ($q) => $q->whereKeyNot($except));
        if (! in_array('all', $types, true)) {
            $query->where(function ($q) use ($types): void {
                $q->whereNull('entity_types')->orWhereJsonLength('entity_types', 0)->orWhereJsonContains('entity_types', 'all');
                foreach ($types as $type) {
                    $q->orWhereJsonContains('entity_types', $type);
                }
            });
        }
        $query->update(['is_default' => false]);
    }
}
