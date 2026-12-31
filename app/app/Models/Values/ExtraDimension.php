<?php

namespace App\Models\Values;

use InvalidArgumentException;
use Skrynya\Laravel\JsonExtra\Contracts\ExtraValue;
use Skrynya\Laravel\Measurements\Dimension;

/** Adapts the shared measurement value object to JSON Extra without reimplementing measurements. */
final class ExtraDimension extends Dimension implements ExtraValue
{
    public static function fromExtra(mixed $value): static
    {
        return self::fromValue($value) ?? throw new InvalidArgumentException('Invalid dimension.');
    }

    /** @return array<array-key,mixed> */
    public function toExtra(): array
    {
        return $this->toStorageArray();
    }
}
