<?php

namespace App\Services\Items;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Enums\Items\CustomAttributeType as Type;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Services\CustomAttributes\AttributeOptionDecorations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\JsonExtra\Support\ExtraData;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemAttributeFacets
{
    public static function supported(CustomAttribute $attribute): bool
    {
        return $attribute->is_filterable && in_array($attribute->type, [Type::SELECT, Type::MULTI_SELECT, Type::BOOLEAN, Type::COUNTRY, Type::CURRENCY], true);
    }

    /**
     * @param  Collection<int,CustomAttribute>  $definitions
     * @return array<string,mixed>
     */
    public static function rules(Collection $definitions): array
    {
        $rules = [];
        foreach ($definitions as $attribute) {
            if (! self::supported($attribute)) {
                continue;
            }
            $rules[ItemAttributeValues::PREFIX.$attribute->code] = ['nullable', 'string', 'max:255', ...match ($attribute->type) {
                Type::SELECT, Type::MULTI_SELECT => [Rule::in($attribute->options ?? [])],
                Type::BOOLEAN => [Rule::in(['true', 'false'])],
                Type::COUNTRY => ['exists:countries,code'],
                Type::CURRENCY => ['exists:currencies,code'],
                default => [],
            }];
        }

        return $rules;
    }

    /**
     * @param  Collection<int,CustomAttribute>  $definitions
     * @param  array<string,mixed>  $filters
     * @param  list<array{value:int,label:string,icon:string,flag:string,disabled:bool}>|null  $countryOptions
     * @param  list<array{value:string,label:string,disabled:bool}>|null  $currencyOptions
     * @return list<array<string,mixed>>
     */
    public function groups(Organization $org, PermissionSet $permissions, Collection $definitions, array $filters, ?array $countryOptions = null, ?array $currencyOptions = null): array
    {
        if (! $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW)) {
            return [];
        }
        $groups = [];
        $countries = $currencies = null;
        foreach ($definitions as $attribute) {
            if ($attribute->organization_id !== $org->id || ! self::supported($attribute)) {
                continue;
            }
            $key = ItemAttributeValues::PREFIX.$attribute->code;
            $matching = ItemQuery::matching($org, $permissions, $filters, $key);
            $counts = $this->counts($matching, $attribute);
            $allowed = match ($attribute->type) {
                Type::SELECT, Type::MULTI_SELECT => $attribute->options ?? [],
                Type::BOOLEAN => ['true', 'false'],
                default => array_map('strval', array_keys($counts)),
            };
            if (isset($filters[$key]) && ! in_array($filters[$key], $allowed, true)) {
                $allowed[] = $filters[$key];
            }
            $options = [];
            $decorations = AttributeOptionDecorations::for($attribute);
            $icons = $decorations['option_icons'];
            $colors = $decorations['option_colors'];
            $foregroundColors = $decorations['option_foreground_colors'];
            foreach ($allowed as $value) {
                $count = $counts[$value] ?? 0;
                if ($count === 0 && ($filters[$key] ?? null) !== $value) {
                    continue;
                }

                $country = null;
                if ($attribute->type === Type::COUNTRY) {
                    $countries ??= array_column($countryOptions ?? ItemReferences::countryOptions(), null, 'flag');
                    $country = $countries[$value] ?? null;
                }
                if ($attribute->type === Type::CURRENCY) {
                    $currencies ??= array_column($currencyOptions ?? ItemReferences::currencyOptions(), 'label', 'value');
                }
                $label = ItemAttributeDisplay::label($attribute, $value, array_column($countries ?? [], 'label', 'flag'), $currencies ?? []) ?? $value;
                $options[] = ['value' => $value, 'label' => $label, 'icon' => $icons[$value] ?? $attribute->icon, 'color' => $colors[$value] ?? null, 'count' => $count,
                    ...(isset($foregroundColors[$value]) ? ['foregroundColor' => $foregroundColors[$value]] : []),
                    ...((isset($icons[$value], $colors[$value]) || isset($foregroundColors[$value])) ? ['colorMode' => 'fill'] : []),
                    ...($country !== null ? ['flag' => $country['flag']] : []),
                ];
            }
            if ($options !== []) {
                $groups[] = ['key' => $key, 'label' => $attribute->translated_name, 'icon' => $attribute->icon, 'kind' => 'choice', 'options' => [['value' => null, 'label' => __('location.all'), 'icon' => 'layers', 'count' => null], ...$options]];
            }
        }

        return $groups;
    }

    /**
     * Expand only the matched rows, then count every option in one grouped query per facet.
     *
     * @param  Builder<Item>  $matching
     * @return array<int|string,int>
     */
    private function counts(Builder $matching, CustomAttribute $attribute): array
    {
        if ($attribute->type === Type::MULTI_SELECT) {
            // A guarded, set-returning PostgreSQL function is needed to count array elements.
            $matching->selectRaw(
                "jsonb_array_elements_text(case when jsonb_typeof(extra::jsonb -> ?) = 'array' then extra::jsonb -> ? else '[]'::jsonb end) as attribute_value",
                [$attribute->code, $attribute->code],
            );
        } elseif (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $attribute->code) === 1) {
            $matching->select(ExtraData::selector($attribute->code).' as attribute_value');
        } else {
            // Custom attribute codes also permit numbers and hyphens. Bound literal
            // keys preserve those correctly (Laravel interprets numeric paths as array indexes).
            $matching->selectRaw('extra::jsonb ->> ? as attribute_value', [$attribute->code]);
        }

        $values = $matching->toBase();

        return $values->newQuery()
            ->fromSub($values, 'attribute_values')
            ->whereNotNull('attribute_value')->select('attribute_value')->selectRaw('count(*) as aggregate')
            ->groupBy('attribute_value')->pluck('aggregate', 'attribute_value')->map(fn ($count) => (int) $count)->all();
    }
}
