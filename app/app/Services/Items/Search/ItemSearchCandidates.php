<?php

namespace App\Services\Items\Search;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Items\IndexedItem;
use App\Models\Items\Item;
use Illuminate\Support\Facades\Log;
use Meilisearch\Exceptions\ApiException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Throwable;

/** Request-local fuzzy candidates; all authoritative filtering remains in PostgreSQL. */
final class ItemSearchCandidates
{
    /** @var array<string,list<int>> */
    private array $memo = [];

    private bool $nestedAttributesAvailable = true;

    public function __construct(private readonly ItemSearchDocuments $documents) {}

    public static function enabled(): bool
    {
        return config('item_search.driver') === 'meilisearch' && filled(config('scout.meilisearch.key'));
    }

    /** @return list<int> */
    public function ids(Organization $org, PermissionSet $permissions, string $term): array
    {
        // Keep literal barcode/numeric/wildcard semantics in the existing SQL query.
        if (! self::enabled() || ! preg_match('/\p{L}/u', $term) || strpbrk($term, '%_\\') !== false) {
            return [];
        }
        $allow = $permissions->allows(PermissionNames::CUSTOM_ATTRIBUTES_VIEW);
        $allowBrand = $permissions->allows(PermissionNames::BRANDS_VIEW);
        $key = $org->id.':'.(int) $allow.':'.(int) $allowBrand.':'.$term;
        if (array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }
        try {
            $fields = ['name', 'description', 'ean', ...($allowBrand ? ['brand'] : [])];
            $base = IndexedItem::search($term)->where('organization_id', $org->id);
            $query = clone $base;
            $includeAttributes = false;
            if ($allow && $this->nestedAttributesAvailable) {
                $definitions = $this->documents->definitions($org);
                if ($definitions->isNotEmpty()) {
                    // The projection contains only active searchable definitions for this organization.
                    // Nested wildcards avoid rejecting individual unused definitions.
                    // The revision prevents stale/disabled attributes from matching.
                    $includeAttributes = true;
                    $query->where('catalog_revision', $this->documents->catalogRevision($definitions));
                }
            }
            $limit = max(1, min(2000, (int) config('item_search.candidate_limit')));
            $options = [
                'attributesToSearchOn' => $includeAttributes ? [...$fields, 'attributes.*'] : $fields,
                'attributesToRetrieve' => ['id', 'revision', ...($allowBrand ? ['brand_revision'] : [])],
                'matchingStrategy' => 'all',
            ];
            try {
                $result = $query->take($limit)->options($options)->raw();
            } catch (ApiException $error) {
                if (! $includeAttributes || $error->errorCode !== 'invalid_search_attributes_to_search_on') {
                    throw $error;
                }
                // An index with zero populated nested fields rejects even the wildcard.
                // Retry only the authorized base fields; no custom data can match this branch.
                $this->nestedAttributesAvailable = false;
                $result = $base->take($limit)->options([...$options, 'attributesToSearchOn' => $fields])->raw();
            }
            // Never silently truncate the result set used for SQL pagination/facets.
            if (! is_array($result) || (int) ($result['totalHits'] ?? $limit) >= $limit) {
                return $this->memo[$key] = [];
            }
            $hits = [];
            foreach ($result['hits'] ?? [] as $hit) {
                if (isset($hit['id'], $hit['revision']) && is_numeric($hit['id']) && is_string($hit['revision'])) {
                    $hits[(int) $hit['id']] = ['revision' => $hit['revision'], 'brand_revision' => $hit['brand_revision'] ?? null];
                }
            }
            if ($hits === []) {
                return $this->memo[$key] = [];
            }

            // Recheck tenant and current data revision without retrieving private Extra.
            $fresh = Item::query()->forOrganization($org)->whereKey(array_keys($hits))
                ->select('id')->selectRaw(ItemSearchDocuments::REVISION_SQL.' as search_revision');
            if ($allowBrand) {
                $this->documents->withBrand($fresh->addSelect('brand_id'), $org);
            }

            return $this->memo[$key] = array_values($fresh->get()
                ->filter(fn (Item $item) => $hits[$item->id]['revision'] === $item->getAttribute('search_revision')
                    && (! $allowBrand || $hits[$item->id]['brand_revision'] === $this->documents->brandRevision($item)))
                ->modelKeys());
        } catch (Throwable $error) {
            Log::warning('Item search index unavailable; using PostgreSQL', ['exception' => $error::class]);

            return $this->memo[$key] = [];
        }
    }
}
