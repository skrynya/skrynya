<?php

namespace App\Services\Spatial;

use Skrynya\Laravel\Measurements\Dimension;
use Skrynya\Laravel\Measurements\Enums\DimensionUnit;
use Skrynya\Laravel\Measurements\Thickness;

final class SpatialDimensions
{
    /** @return array{width:?float,height:?float,depth:?float} All units are millimeters; missing axes remain unknown. */
    public static function read(?Dimension $dimension, ?Dimension $fallback = null): array
    {
        return [
            'width' => self::axis($dimension, 'width') ?? self::axis($fallback, 'width'),
            'height' => self::axis($dimension, 'height') ?? self::axis($fallback, 'height'),
            'depth' => self::axis($dimension, 'length') ?? self::axis($fallback, 'length'),
        ];
    }

    /** @return array{width:float,height:float,depth:float}|null */
    public static function complete(?Dimension $dimension): ?array
    {
        $size = self::read($dimension);

        return $size['width'] !== null && $size['height'] !== null && $size['depth'] !== null ? $size : null;
    }

    private static function axis(?Dimension $dimension, string $axis): ?float
    {
        if ($dimension === null || $dimension->getUnitValue() !== $dimension->unit->value) {
            return null;
        }
        $value = (float) $dimension->unit->convertTo($dimension->{$axis}, DimensionUnit::MM);

        return is_finite($value) && $value > 0 ? $value : null;
    }

    public static function thickness(?Thickness $value): ?float
    {
        $mm = (float) $value?->convertTo(DimensionUnit::MM)?->value();

        return is_finite($mm) && $mm > 0 ? $mm : null;
    }
}
