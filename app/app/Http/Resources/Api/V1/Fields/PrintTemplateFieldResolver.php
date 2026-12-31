<?php

namespace App\Http\Resources\Api\V1\Fields;

use App\Models\Stickers\PrintTemplate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use LogicException;
use Skrynya\Laravel\ApiResources\Attributes\ResourceField;
use Skrynya\Laravel\ApiResources\Contracts\FieldResolver;

final class PrintTemplateFieldResolver implements FieldResolver
{
    public function resolve(Model $model, Request $request, ResourceField $field): mixed
    {
        if (! $model instanceof PrintTemplate) {
            throw new LogicException('The model must be a print template.');
        }

        return match ($field->source) {
            'entity_types' => $model->entity_types ?: ['all'],
            'options' => $this->options($model->options ?: []),
            'items_config' => array_map(fn (array $part) => [...$part, 'copies' => (int) ($part['copies'] ?? 1)], $model->items_config),
            default => throw new LogicException('Unknown print template field.'),
        };
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>|object
     */
    private function options(array $options): array|object
    {
        if ($options === []) {
            return (object) [];
        }
        foreach (['accent_colors', 'visible_fields'] as $map) {
            if (array_key_exists($map, $options)) {
                $options[$map] = (object) $options[$map];
            }
        }
        foreach (['show_ean', 'show_image', 'auto_fill_sheet'] as $flag) {
            if (array_key_exists($flag, $options)) {
                $options[$flag] = (bool) $options[$flag];
            }
        }

        return $options;
    }
}
