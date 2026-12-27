<?php

namespace App\Services\Items;

use App\Enums\Items\CustomAttributeType as Type;
use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\Items\CustomAttribute;
use App\Services\LocaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Skrynya\Laravel\DatabaseSearch\SearchPattern;
use Skrynya\Laravel\DatabaseSearch\SearchSelectors;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemAttributeSearch
{
    // A correlated JSON key is a database column, not a static Laravel JSON selector.
    private const VALUE = '(items.extra::jsonb ->> custom_attributes.code)';

    /** The correlated subquery matches only values actually stored on the outer item.
     *
     * @return Builder<CustomAttribute>
     */
    public static function matching(Organization $org, string $search): Builder
    {
        $pattern = SearchPattern::containsLiteral($search);
        $locales = app(LocaleService::class)->codes();
        // Search the value's code/name only, not the full country or currency directory fields.
        $referenceSelectors = ['code', 'name', ...SearchSelectors::translations(['name'], $locales)];
        $booleanValues = self::matchingBooleans($search, $locales);
        $value = DB::raw(self::VALUE);

        return CustomAttribute::query()->forOrganization($org)->searchableItemValues()->selectRaw('1')
            ->whereNotNull($value)
            ->where(function (Builder $attributes) use ($search, $pattern, $locales, $referenceSelectors, $booleanValues, $value): void {
                $attributes->whereLike($value, $pattern)
                    ->orWhere(fn (Builder $choices) => $choices
                        ->whereIn('type', [Type::SELECT->value, Type::MULTI_SELECT->value])
                        ->whereTranslatedJsonValues(
                            search: $search,
                            jsonColumn: 'items.extra',
                            keyColumn: 'custom_attributes.code',
                            translationsColumn: 'custom_attributes.translations',
                            translationField: 'options',
                            locales: $locales,
                        ));

                foreach ([Type::COUNTRY->value => Country::class, Type::CURRENCY->value => Currency::class] as $type => $model) {
                    $reference = $model::query();
                    $attributes->orWhere(fn (Builder $attribute) => $attribute->where('type', $type)->whereExists(
                        $reference->selectRaw('1')
                            ->where($reference->getModel()->qualifyColumn('code'), '=', $value)
                            ->whereAny($referenceSelectors, 'ilike', $pattern),
                    ));
                }

                if ($booleanValues !== []) {
                    $attributes->orWhere(fn (Builder $boolean) => $boolean->where('type', Type::BOOLEAN->value)->whereIn($value, $booleanValues));
                }
            });
    }

    /** @param list<string> $locales
     * @return list<string>
     */
    private static function matchingBooleans(string $search, array $locales): array
    {
        $values = [];
        foreach (['true' => 'item.yes', 'false' => 'item.no'] as $value => $key) {
            foreach ($locales as $locale) {
                if (mb_stripos(Lang::string($key, locale: $locale), $search) !== false) {
                    $values[] = $value;
                    break;
                }
            }
        }

        return $values;
    }
}
