<?php

namespace App\Services\Items\Search;

use App\Enums\Items\CustomAttributeType as Type;
use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use App\Services\LocaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Lang;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemSearchDocuments
{
    /** Hash only the actual searchable item data; computed by PostgreSQL on both paths. */
    public const REVISION_SQL = 'md5(jsonb_build_array(items.name, items.description, items.ean::text, items.translations::jsonb, items.extra::jsonb)::text)';

    /** @return Builder<Item> */
    public function query(Organization $org): Builder
    {
        return $this->withBrand(Item::query()->forOrganization($org)->select(['id', 'organization_id', 'brand_id', 'name', 'description', 'ean', 'translations', 'extra'])
            ->selectRaw(self::REVISION_SQL.' as search_revision'), $org);
    }

    /**
     * Load searchable brand data in one scoped query for the whole batch.
     *
     * @param  Builder<Item>  $query
     * @return Builder<Item>
     */
    public function withBrand(Builder $query, Organization $org): Builder
    {
        return $query->with(['brand' => fn ($brand) => $brand->where('organization_id', $org->id)->select(['id', 'organization_id', 'name', 'translations'])]);
    }

    /** The index must not return stale brand matches after reassignment, rename or removal. */
    public function brandRevision(Item $item): string
    {
        $brand = $item->brand;

        return hash('sha256', json_encode([$item->brand_id, $brand?->name, $brand?->translations], JSON_THROW_ON_ERROR));
    }

    /** @return Collection<int, CustomAttribute> */
    public function definitions(Organization $org): Collection
    {
        return CustomAttribute::query()->forOrganization($org)->searchableItemValues()->orderBy('id')->get(['id', 'code', 'type', 'options', 'translations']);
    }

    /** @param Collection<int,CustomAttribute> $definitions */
    public function catalogRevision(Collection $definitions): string
    {
        return hash('sha256', json_encode($definitions->map(fn (CustomAttribute $attribute) => $attribute->getRawOriginal())->all(), JSON_THROW_ON_ERROR));
    }

    /**
     * @param  Collection<int,Item>  $items
     * @param  Collection<int,CustomAttribute>  $definitions
     * @return list<array<string,mixed>>
     */
    public function batch(Collection $items, Collection $definitions): array
    {
        $locales = app(LocaleService::class)->codes();
        $countries = $definitions->contains(fn (CustomAttribute $attribute) => $attribute->type === Type::COUNTRY)
            ? Country::query()->get(['code', 'name', 'translations'])->keyBy('code') : collect();
        $currencies = $definitions->contains(fn (CustomAttribute $attribute) => $attribute->type === Type::CURRENCY)
            ? Currency::query()->get(['code', 'name', 'translations'])->keyBy('code') : collect();
        $catalog = $this->catalogRevision($definitions);
        $documents = [];
        foreach ($items as $item) {
            $extra = $item->getExtraArray();
            $values = [];
            foreach ($definitions as $attribute) {
                if (! array_key_exists($attribute->code, $extra)) {
                    continue;
                }
                $raw = $extra[$attribute->code];
                $parts = $attribute->type === Type::MULTI_SELECT && is_array($raw) ? $raw : [$raw];
                $text = [];
                foreach ($parts as $part) {
                    if (is_scalar($part)) {
                        $text[] = is_bool($part) ? ($part ? 'true' : 'false') : (string) $part;
                    }
                    foreach ($locales as $locale) {
                        if (is_string($part) && $attribute->type->hasOptions()) {
                            $label = $attribute->getTranslation('options', $locale, useFallback: false);
                            if (is_array($label) && is_string($label[$part] ?? null)) {
                                $text[] = $label[$part];
                            }
                        } elseif ($attribute->type === Type::COUNTRY && is_string($part) && ($country = $countries->get($part))) {
                            $text[] = $country->name;
                            $text[] = $country->getTranslation('name', $locale, useFallback: false);
                        } elseif ($attribute->type === Type::CURRENCY && is_string($part) && ($currency = $currencies->get($part))) {
                            $text[] = $currency->name;
                            $text[] = $currency->getTranslation('name', $locale, useFallback: false);
                        } elseif ($attribute->type === Type::BOOLEAN && is_bool($part)) {
                            $text[] = Lang::string($part ? 'item.yes' : 'item.no', locale: $locale);
                        }
                    }
                }
                if ($text !== []) {
                    // Keys are stable definition IDs, not user-controlled JSON selectors.
                    $values['a'.$attribute->id] = $this->strings($text);
                }
            }
            $brand = $item->brand;
            $documents[] = [
                'id' => $item->id, 'organization_id' => $item->organization_id,
                'revision' => $item->getAttribute('search_revision'),
                'catalog_revision' => $catalog,
                'brand_revision' => $this->brandRevision($item),
                'brand' => $brand === null ? [] : $this->strings([$brand->name, ...array_map(fn ($locale) => $brand->getTranslation('name', $locale, useFallback: false), $locales)]),
                'name' => $this->strings([$item->name, ...array_map(fn ($locale) => $item->getTranslation('name', $locale, useFallback: false), $locales)]),
                'description' => $this->strings([$item->description, ...array_map(fn ($locale) => $item->getTranslation('description', $locale, useFallback: false), $locales)]),
                'ean' => $item->ean?->__toString(),
                'attributes' => (object) $values,
            ];
        }

        return $documents;
    }

    /** @return array<string,mixed> */
    public function documentFor(Item $item): array
    {
        $org = Organization::query()->findOrFail($item->organization_id);

        return $this->batch($this->query($org)->whereKey($item->id)->get(), $this->definitions($org))[0] ?? [];
    }

    /** @param array<mixed> $values
     * @return list<string>
     */
    private function strings(array $values): array
    {
        return array_values(array_unique(array_filter($values, fn ($value) => is_string($value) && $value !== '')));
    }
}
