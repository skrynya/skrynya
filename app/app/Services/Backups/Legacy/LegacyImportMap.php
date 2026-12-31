<?php

namespace App\Services\Backups\Legacy;

use App\Services\Backups\BackupFailure;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Shortflake\Shortflake;

final class LegacyImportMap
{
    public const MORPHS = ['location' => 'locations', 'floor' => 'floors', 'room' => 'rooms', 'equipment' => 'equipments', 'shelf' => 'shelfs', 'container' => 'containers', 'vehicle' => 'vehicles', 'person' => 'persons'];

    public const FOREIGN = [
        'unit_of_measurement_type_id' => 'unit_of_measurement_types', 'unit_of_measurement_id' => 'unit_of_measurements',
        'brand_id' => 'brands', 'country_id' => 'countries', 'category_id' => 'categories', 'tag_id' => 'tags',
        'item_type_id' => 'item_types', 'custom_attribute_id' => 'custom_attributes', 'location_id' => 'locations',
        'floor_id' => 'floors', 'room_id' => 'rooms', 'equipment_type_id' => 'equipment_types',
        'equipment_id' => 'equipments', 'equipment_section_id' => 'equipment_sections', 'shelf_id' => 'shelfs',
        'container_type_id' => 'container_types', 'container_id' => 'containers', 'parent_container_id' => 'containers',
        'item_id' => 'items', 'item_collection_id' => 'item_collections', 'serial_number_id' => 'serial_numbers',
        'person_id' => 'persons', 'owner_person_id' => 'persons', 'vehicle_id' => 'vehicles',
    ];

    /** @var array<string,array<int|string,int>> */
    private array $ids = [];

    /** @var array<int|string,int> */
    private array $organizations = [];

    /** @var array<string,array<int|string,string|null>> */
    private array $sourceOwners = [];

    private ?string $source = null;

    /** @var array<string,array<int|string,array<string,mixed>>> */
    private array $adjustments = [];

    /** @var array<string,array<string,array<int|string,true>>> */
    private array $reserved = [];

    /** @var array<string,array<string,array<int|string,mixed>>> */
    private array $codes = [];

    /** @var array<string,array<int|string,int>> */
    private array $owners = [];

    /** @var array<string,array<int|string,true>> */
    private array $reused = [];

    /** @var array<int,bool> */
    private array $globalAttributes = [];

    /** @var array<int|string,true> */
    private array $scopedSourceAttributes = [];

    /** @var array<string,array<int|string,int>> */
    private array $manualAttributes = [];

    private LegacyCatalogDeduplication $catalog;

    /** @var array<int|string,string|null> */
    private array $knownUsers = [];

    private int $rows = 0;

    public function __construct(private readonly int $targetOrganization, private readonly Shortflake $shortflake)
    {
        $this->catalog = new LegacyCatalogDeduplication;
    }

    public static function id(mixed $value): string
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^[1-9][0-9]{0,18}$/D', (string) $value) || (strlen((string) $value) === 19 && strcmp((string) $value, '9223372036854775807') > 0)) {
            throw new BackupFailure('legacy_reference');
        }

        return (string) $value;
    }

    /** @param array<string,mixed> $row */
    public function registerUser(array $row): void
    {
        $id = self::id($row['id'] ?? null);
        if (array_key_exists($id, $this->knownUsers)) {
            throw new BackupFailure('legacy_reference');
        }
        // Neither passwords nor legacy ACL cross the migration boundary.
        $name = $row['full_name'] ?? $row['name'] ?? $row['nickname'] ?? null;
        $this->knownUsers[$id] = is_string($name) && trim($name) !== '' ? mb_substr(trim($name), 0, 120) : null;
    }

    /** @param array<string,mixed> $row */
    public function allocate(string $table, array $row, ?int $organization = null, ?int $existing = null, ?string $source = null): int
    {
        $id = self::id($row['id'] ?? null);
        if (isset($this->ids[$table][$id]) || ++$this->rows > 500000) {
            throw new BackupFailure('legacy_reference');
        }
        $this->ids[$table][$id] = $existing ?? $this->shortflake->next();
        if ($organization !== null) {
            $this->owners[$table][$id] = $organization;
            $this->sourceOwners[$table][$id] = $source ?? $this->source;
        }

        return $this->ids[$table][$id];
    }

    public function organization(mixed $owner): int
    {
        $key = self::id($owner);
        if (! array_key_exists($key, $this->knownUsers)) {
            throw new BackupFailure('legacy_reference');
        }
        $this->organizations[$key] = $this->targetOrganization;

        return $this->targetOrganization;
    }

    public function source(string $table, mixed $id): string
    {
        return $this->sourceOwners[$table][self::id($id)] ?? throw new BackupFailure('legacy_reference');
    }

    public function selectSource(string $source): void
    {
        $this->source = $source;
    }

    /** @param array<string,mixed> $row */
    public function allocateEntity(string $table, array $row): void
    {
        $source = self::id($row['owner_id'] ?? null);
        $org = $this->organization($source);
        $this->selectSource($source);
        $sourceId = self::id($row['id']);
        $comparison = $row;
        if ($table === 'categories') {
            $comparison['parent_id'] = isset($row['parent_id']) ? $this->get('categories', $row['parent_id'], $org) : null;
        }
        if ($table === 'custom_attributes' && isset($row['unit_of_measurement_id'])) {
            $comparison['unit_of_measurement_id'] = $this->get('unit_of_measurements', $row['unit_of_measurement_id']);
        }
        $candidate = $this->catalog->candidate($table, $org, $comparison);
        if ($candidate !== null) {
            $id = $this->allocate($table, $row, $org, (int) $candidate['id'], $source);
            $this->reused[$table][$sourceId] = true;
            if (in_array($table, ['item_types', 'custom_attributes'], true)) {
                $this->codes[$source][$table][$row['code']] = $candidate['code'];
            }
            $global = $table === 'custom_attributes' && $this->targetIsGlobal($id, $candidate);
            if ($table === 'custom_attributes' && ! $global && $this->sourceIsGlobal($row)) {
                $this->manualAttributes[$source][$row['code']] = $id;
            }
            $this->catalog->remember($table, LegacyCatalogDeduplication::merge($table, $candidate, $comparison, $global));

            return;
        }
        $id = $this->allocate($table, $row, $org, source: $source);
        // Keep existing inventory and definitions unchanged. Conflicts are renamed
        // deterministically, except physical identities which cannot be duplicated.
        $fields = match ($table) {
            'brands', 'categories', 'tags' => ['name'],
            'item_types', 'equipment_types', 'locations', 'container_types' => ['code', 'name'],
            'item_collections', 'custom_attributes' => ['code'],
            'serial_numbers' => ['serial_number'],
            'vehicles' => ['vin_number'],
            default => [],
        };
        foreach ($fields as $field) {
            $value = $row[$field] ?? null;
            if (! is_string($value) || $value === '') {
                continue;
            }
            $candidate = $value;
            $attempt = 0;
            while (isset($this->reserved[$table][$field][$candidate]) || DB::table($table)->where('organization_id', $org)->where($field, $candidate)->exists()) {
                if (in_array($field, ['serial_number', 'vin_number'], true)) {
                    throw new BackupFailure('legacy_conflict');
                }
                $suffix = ($field === 'code' ? '-import-' : ' · import ').$id.(++$attempt > 1 ? '-'.$attempt : '');
                $candidate = mb_substr($value, 0, 255 - mb_strlen($suffix)).$suffix;
            }
            $this->reserved[$table][$field][$candidate] = true;
            if ($candidate !== $value) {
                $this->adjustments[$table][self::id($row['id'])][$field] = $candidate;
            }
            if ($field === 'code' && in_array($table, ['item_types', 'custom_attributes'], true)) {
                $this->codes[$source][$table][$value] = $candidate;
            }
        }
        $comparison = array_replace($comparison, $this->adjustments[$table][$sourceId] ?? [], ['id' => $id]);
        $this->catalog->remember($table, $comparison);
        if ($table === 'custom_attributes') {
            $this->globalAttributes[$id] = $this->sourceIsGlobal($row);
        }
    }

    public function markScopedAttribute(mixed $id): void
    {
        $this->scopedSourceAttributes[self::id($id)] = true;
    }

    /** @param array<string,mixed> $row */
    private function sourceIsGlobal(array $row): bool
    {
        return ! isset($this->scopedSourceAttributes[self::id($row['id'])]) && LegacyRows::object($row['item_types'] ?? null) === [];
    }

    /** @param array<string,mixed> $candidate */
    private function targetIsGlobal(int $id, array $candidate): bool
    {
        if (! array_key_exists($id, $this->globalAttributes)) {
            $global = LegacyRows::object($candidate['item_types'] ?? null) === [];
            foreach (LegacyCatalogDeduplication::SCOPES as $table => $field) {
                if (DB::table($table)->where('organization_id', $this->targetOrganization)->where('custom_attribute_id', $id)->exists()) {
                    $global = false;
                }
            }
            $this->globalAttributes[$id] = $global;
        }

        return $this->globalAttributes[$id];
    }

    public function globalAttribute(int $id): bool
    {
        return $this->globalAttributes[$id] ?? false;
    }

    public function reused(string $table, mixed $sourceId): bool
    {
        return isset($this->reused[$table][self::id($sourceId)]);
    }

    public function reusedCount(): int
    {
        return array_sum(array_map('count', $this->reused));
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    public function adjusted(string $table, array $row): array
    {
        return array_replace($row, $this->adjustments[$table][self::id($row['id'])] ?? []);
    }

    /**
     * @param  array<string,mixed>  $row
     * @return array<string,mixed>
     */
    public function remapCodes(string $table, array $row): array
    {
        if ($table === 'custom_attributes' && isset($row['item_types'])) {
            $row['item_types'] = array_map(fn ($code) => $this->codes[$this->source]['item_types'][$code] ?? $code, LegacyRows::object($row['item_types']));
        }
        if (in_array($table, ['items', 'serial_numbers'], true)) {
            $extra = LegacyRows::object($row['extra'] ?? null);
            foreach ($this->codes[$this->source]['custom_attributes'] ?? [] as $old => $new) {
                if ($old !== $new && array_key_exists($old, $extra)) {
                    if (array_key_exists($new, $extra)) {
                        throw new BackupFailure('legacy_conflict');
                    }
                    $extra[$new] = $extra[$old];
                    unset($extra[$old]);
                }
            }
            if ($table === 'items') {
                $manual = [];
                foreach ($this->manualAttributes[$this->source] ?? [] as $code => $id) {
                    if (isset($extra[$code])) {
                        $manual[] = $id;
                    }
                }
                if ($manual !== []) {
                    $extra['$manual_attribute_ids'] = array_values(array_unique([...($extra['$manual_attribute_ids'] ?? []), ...$manual]));
                }
            }
            $row['extra'] = $extra;
        }

        return $row;
    }

    public function get(string $table, mixed $id, ?int $organization = null): int
    {
        $key = self::id($id);
        if (! isset($this->ids[$table][$key]) || ($organization !== null && isset($this->owners[$table][$key]) && $this->owners[$table][$key] !== $organization) || ($this->source !== null && isset($this->sourceOwners[$table][$key]) && $this->sourceOwners[$table][$key] !== $this->source)) {
            throw new BackupFailure('legacy_reference');
        }

        return $this->ids[$table][$key];
    }

    public function owner(string $table, mixed $id): int
    {
        return $this->owners[$table][self::id($id)] ?? throw new BackupFailure('legacy_reference');
    }

    /** @param array<string,mixed> $row */
    public function morph(array &$row, string $type, string $id, int $organization): void
    {
        if (($row[$type] ?? null) === null && ($row[$id] ?? null) === null) {
            return;
        }
        $kind = $row[$type] ?? null;
        if (is_string($kind) && str_contains($kind, '\\')) {
            $kind = strtolower(substr($kind, strrpos($kind, '\\') + 1));
        }
        if (! is_string($kind) || ! isset(self::MORPHS[$kind])) {
            throw new BackupFailure('legacy_reference');
        }
        $row[$type] = $kind;
        $row[$id] = $this->get(self::MORPHS[$kind], $row[$id] ?? null, $organization);
    }

    /** @param array<string,mixed> $row */
    public function reference(string $table, array $row): void
    {
        $key = LegacyArchive::REFERENCES[$table];
        $value = $row[$key] ?? null;
        if (! is_string($value) || $value === '') {
            throw new BackupFailure('legacy_reference');
        }
        $existing = DB::table($table)->where($key, $value)->value('id');
        $id = $this->allocate($table, $row, existing: $existing === null ? null : (int) $existing);
        if ($existing !== null) {
            return;
        }
        foreach (['created_by_id', 'updated_by_id'] as $field) {
            if (array_key_exists($field, $row)) {
                $row[$field] = null;
            }
        }
        $extra = LegacyRows::object($row['extra'] ?? null);
        $currencyId = null;
        if ($table === 'countries') {
            foreach (['name', 'iso3', 'numeric_code', 'phone_code', 'capital'] as $field) {
                $row[$field] ??= $extra[$field] ?? null;
            }
            $row['name'] ??= $row['code'];
            $currencyId = isset($row['currency_id']) ? $this->get('currencies', $row['currency_id']) : null;
            if ($currencyId === null && is_string($extra['currency_code'] ?? null)) {
                $currencyId = DB::table('currencies')->where('code', $extra['currency_code'])->value('id');
            }
            unset($row['currency_id']);
        }
        if ($table === 'currencies') {
            foreach (['name', 'sign', 'icon'] as $field) {
                $row[$field] ??= $extra[$field] ?? null;
            }
            $row['name'] ??= $row['code'];
        }
        if ($table === 'unit_of_measurements' && isset($row['unit_of_measurement_type_id'])) {
            $row['unit_of_measurement_type_id'] = $this->get('unit_of_measurement_types', $row['unit_of_measurement_type_id']);
        }
        $row['id'] = $id;
        DB::table($table)->insert(LegacyRows::columns($table, $row));
        if ($table === 'countries' && $currencyId !== null) {
            DB::table('country_currency')->insert(['country_id' => $id, 'currency_id' => $currencyId]);
        }
    }

    /** @return list<int> */
    public function organizations(): array
    {
        return array_values(array_unique($this->organizations));
    }
}
