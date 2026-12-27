<?php

namespace App\Services\Items\Search;

use App\Jobs\RefreshItemSearchIndex;
use App\Models\General\Country;
use App\Models\General\Currency;
use App\Models\Items\Brand;
use App\Models\Items\CustomAttribute;
use App\Models\Items\Item;
use Skrynya\Laravel\Organizations\Models\Organization;

final class ItemSearchEvents
{
    public static function register(): void
    {
        Item::saved(function (Item $item): void {
            if (ItemSearchCandidates::enabled() && ($item->wasRecentlyCreated || $item->wasChanged(['name', 'description', 'ean', 'brand_id', 'translations', 'extra']))) {
                RefreshItemSearchIndex::dispatch($item->organization_id, [$item->id])->afterCommit();
            }
        });
        Item::deleted(function (Item $item): void {
            if (ItemSearchCandidates::enabled()) {
                RefreshItemSearchIndex::dispatch($item->organization_id, [$item->id])->afterCommit();
            }
        });
        Brand::saved(function (Brand $brand): void {
            if (ItemSearchCandidates::enabled() && $brand->wasChanged(['name', 'translations'])) {
                RefreshItemSearchIndex::dispatch($brand->organization_id, brandId: $brand->id)->afterCommit();
            }
        });
        Brand::deleted(function (Brand $brand): void {
            if (ItemSearchCandidates::enabled()) {
                // Direct deletion can set item foreign keys to null without item events.
                RefreshItemSearchIndex::dispatch($brand->organization_id)->afterCommit();
            }
        });
        CustomAttribute::saved(function (CustomAttribute $attribute): void {
            if (ItemSearchCandidates::enabled() && ($attribute->wasRecentlyCreated || $attribute->wasChanged(['code', 'type', 'options', 'translations', 'is_active', 'is_searchable']))) {
                RefreshItemSearchIndex::dispatch($attribute->organization_id)->afterCommit();
            }
        });
        CustomAttribute::deleted(function (CustomAttribute $attribute): void {
            if (ItemSearchCandidates::enabled()) {
                RefreshItemSearchIndex::dispatch($attribute->organization_id)->afterCommit();
            }
        });
        Organization::deleted(function (Organization $org): void {
            if (ItemSearchCandidates::enabled()) {
                RefreshItemSearchIndex::dispatch($org->id)->afterCommit();
            }
        });
        foreach ([Country::class, Currency::class] as $model) {
            $refresh = function (): void {
                if (ItemSearchCandidates::enabled()) {
                    RefreshItemSearchIndex::dispatch(null)->afterCommit();
                }
            };
            $model::saved($refresh);
            $model::deleted($refresh);
        }
    }
}
