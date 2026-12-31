<?php

namespace App\Services\Measurements;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;

/** Strict editable projection of the package value object, excluding legacy aliases and extra metadata. */
final class DimensionFields
{
    private const MIN = 0.0001;

    private const MAX = 1000000000;

    private const PRECISION = 4;

    public const EDITOR_PROPS = ['min' => self::MIN, 'max' => self::MAX, 'precision' => self::PRECISION];

    private const AXES = ['width', 'length', 'height'];

    /** @return array<string,mixed>|null */
    public static function values(?Dimension $dimension): ?array
    {
        return $dimension === null ? null : [
            ...Arr::only($dimension->toArray(), self::AXES),
            'unit' => $dimension->getUnitValue(),
        ];
    }

    /** @return array<string,mixed> */
    public static function rules(string $field = 'dimension'): array
    {
        $axes = array_map(fn (string $axis) => $field.'.'.$axis, self::AXES);
        $rules = [
            $field => ['sometimes', 'nullable', 'array:'.implode(',', [...self::AXES, 'unit'])],
            $field.'.unit' => ['required_with:'.implode(',', $axes), 'nullable', Rule::in(DimensionUnit::values())],
        ];
        foreach ($axes as $axis) {
            $rules[$axis] = ['nullable', 'numeric', 'min:'.self::MIN, 'max:'.self::MAX, 'decimal:0,'.self::PRECISION];
        }

        return $rules;
    }
}
