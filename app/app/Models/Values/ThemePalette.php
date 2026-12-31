<?php

namespace App\Models\Values;

use InvalidArgumentException;
use JsonSerializable;

final readonly class ThemePalette implements JsonSerializable
{
    public const array FIELDS = ['accent', 'text', 'success', 'error', 'destructive', 'warning', 'info', 'surface', 'on_fill'];

    public const array COLOR_RULES = ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'];

    public function __construct(
        public ?string $accent = null,
        public ?string $text = null,
        public ?string $success = null,
        public ?string $error = null,
        public ?string $destructive = null,
        public ?string $warning = null,
        public ?string $info = null,
        public ?string $surface = null,
        public ?string $on_fill = null,
    ) {
        foreach ($this->jsonSerialize() as $color) {
            if ($color !== null && preg_match('/^#[0-9a-fA-F]{6}$/D', $color) !== 1) {
                throw new InvalidArgumentException('Invalid theme color.');
            }
        }
    }

    /** @param array<string,mixed> $colors */
    public static function fromArray(array $colors): self
    {
        if (array_diff(array_keys($colors), self::FIELDS) !== []) {
            throw new InvalidArgumentException('Unknown theme color.');
        }
        foreach ($colors as &$color) {
            if ($color !== null && ! is_string($color)) {
                throw new InvalidArgumentException('Invalid theme color.');
            }
            $color = $color === null ? null : strtolower($color);
        }
        unset($color);

        return new self(...$colors);
    }

    /** Overlay selected colors, preserving inherited values. */
    public function overlay(self $override): self
    {
        return self::fromArray(array_replace($this->jsonSerialize(), array_filter($override->jsonSerialize(), fn ($color) => $color !== null)));
    }

    /**
     * Explicit null clears a color, while omitted keys are preserved.
     *
     * @param  array<string,mixed>  $colors
     */
    public function patch(array $colors): self
    {
        return self::fromArray(array_replace($this->jsonSerialize(), $colors));
    }

    /** @return array<array-key,mixed> */
    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}
