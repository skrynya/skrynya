<?php

namespace Tests\Fixtures;

use Skrynya\Laravel\Settings\Attributes\Setting;
use Skrynya\Laravel\Settings\Enums\SettingType;

#[Setting('page_size', SettingType::Integer, 25, rules: ['integer', 'min:1', 'max:100'])]
#[Setting('integration.api_key', SettingType::String, null, nullable: true, encrypted: true)]
final class PackageSettingsExample {}
