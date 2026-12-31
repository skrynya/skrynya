<?php

namespace App\Models\Values;

use InvalidArgumentException;
use JsonSerializable;
use Skrynya\Laravel\JsonExtra\Contracts\ExtraValue;

final readonly class Theme implements ExtraValue, JsonSerializable
{
    public function __construct(
        public ThemePalette $light = new ThemePalette,
        public ThemePalette $dark = new ThemePalette,
    ) {}

    public static function defaults(): self
    {
        return new self(
            new ThemePalette('#174da6', '#1f2937', '#15803d', '#dc2626', '#dc2626', '#d97706', '#0369a1', surface: '#ffffff'),
            new ThemePalette('#3193da', '#f3f4f6', '#34d399', '#f87171', '#f87171', '#fbbf24', '#38bdf8', surface: '#1f2937'),
        );
    }

    public static function fromAccent(?string $accent): self
    {
        $palette = new ThemePalette(accent: $accent);

        return new self($palette, $palette);
    }

    public static function fromExtra(mixed $value): static
    {
        if (! is_array($value) || array_diff(array_keys($value), ['light', 'dark']) !== []) {
            throw new InvalidArgumentException('Invalid theme.');
        }
        foreach ($value as $palette) {
            if ($palette !== null && ! is_array($palette)) {
                throw new InvalidArgumentException('Invalid theme palette.');
            }
        }

        return new self(ThemePalette::fromArray($value['light'] ?? []), ThemePalette::fromArray($value['dark'] ?? []));
    }

    /** @param array<string,mixed>|null $input */
    public function patch(?array $input): self
    {
        if ($input === null) {
            return new self;
        }
        // Validate the patch shape before applying it to existing preferences.
        self::fromExtra($input);

        return new self(
            array_key_exists('light', $input) ? ($input['light'] === null ? new ThemePalette : $this->light->patch($input['light'])) : $this->light,
            array_key_exists('dark', $input) ? ($input['dark'] === null ? new ThemePalette : $this->dark->patch($input['dark'])) : $this->dark,
        );
    }

    public function overlay(self $override): self
    {
        return new self($this->light->overlay($override->light), $this->dark->overlay($override->dark));
    }

    public function withAccent(?string $accent): self
    {
        return $this->patch(['light' => ['accent' => $accent], 'dark' => ['accent' => $accent]]);
    }

    /** @return array<array-key,mixed> */
    public function toExtra(): array
    {
        return ['light' => $this->light->jsonSerialize(), 'dark' => $this->dark->jsonSerialize()];
    }

    /** @return array<array-key,mixed> */
    public function jsonSerialize(): array
    {
        return $this->toExtra();
    }

    /** @return array<string,mixed> */
    public static function rules(string $field = 'theme', bool $required = false): array
    {
        $rules = [$field => [$required ? 'present' : 'sometimes', 'nullable', 'array:light,dark']];
        foreach (['light', 'dark'] as $mode) {
            $rules[$field.'.'.$mode] = ['sometimes', 'nullable', 'array:'.implode(',', ThemePalette::FIELDS)];
            foreach (ThemePalette::FIELDS as $color) {
                $rules[$field.'.'.$mode.'.'.$color] = ['sometimes', ...ThemePalette::COLOR_RULES];
            }
        }

        return $rules;
    }
}
