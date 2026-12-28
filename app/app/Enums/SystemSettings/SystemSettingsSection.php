<?php

namespace App\Enums\SystemSettings;

use App\Authorization\PermissionNames;
use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\General\Icon;
use App\Models\General\UnitOfMeasurement;
use App\Models\General\UnitOfMeasurementType;
use Illuminate\Database\Eloquent\Model;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;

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
        $resource = match ($this) {
            self::Appearance => 'settings',
            self::Countries => 'countries',
            self::Currencies => 'currencies',
            self::UnitTypes => 'unit_of_measurement_types',
            self::Units => 'units_of_measurement',
            self::Icons => 'icons',
        };

        return Permissions::name($resource, $action, PermissionScope::Global);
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
        // Navigation configuration is loaded before Laravel facades are available.
        return [PermissionNames::SETTINGS_VIEW, PermissionNames::COUNTRIES_VIEW, PermissionNames::CURRENCIES_VIEW,
            PermissionNames::UNITS_OF_MEASUREMENT_VIEW, PermissionNames::UNIT_OF_MEASUREMENT_TYPES_VIEW, PermissionNames::ICONS_VIEW];
    }
}
