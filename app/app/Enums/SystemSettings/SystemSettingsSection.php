<?php

namespace App\Enums\SystemSettings;

use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use Illuminate\Database\Eloquent\Model;

enum SystemSettingsSection: string
{
    case Appearance = 'appearance';
    case Countries = 'countries';
    case Currencies = 'currencies';
    case Units = 'units';
    case UnitTypes = 'unit-types';
    case Icons = 'icons';

    public function permission(string $action = 'view'): string
    {
        return match ($this) {
            self::Appearance => 'settings',
            self::Countries => 'countries',
            self::Currencies => 'currencies',
            self::UnitTypes => 'unit_of_measurement_types',
            self::Units => 'units_of_measurement',
            self::Icons => 'icons',
        }.'.'.$action;
    }

    public function isReference(): bool
    {
        return $this !== self::Appearance;
    }

    /** @return class-string<Model> */
    public function model(): string
    {
        return match ($this) {
            self::Countries => Country::class,
            self::Currencies => Currency::class,
            self::UnitTypes => UnitOfMeasurementType::class,
            self::Units => UnitOfMeasurement::class,
            self::Icons => Icon::class,
            self::Appearance => throw new \InvalidArgumentException('Not a reference directory.'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Appearance => 'palette',
            self::Countries => 'flag',
            self::Currencies => 'coins',
            self::UnitTypes => 'scale',
            self::Units => 'ruler',
            self::Icons => 'sparkles',
        };
    }

    public function href(): string
    {
        return match ($this) {
            self::Appearance => route('system-settings.index', absolute: false),
            default => route('system-settings.catalog', ['section' => $this->value], absolute: false),
        };
    }

    /** @return list<string> */
    public static function permissions(): array
    {
        return array_map(fn (self $section) => $section->permission(), self::cases());
    }
}
