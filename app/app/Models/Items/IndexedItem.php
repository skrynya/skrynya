<?php

namespace App\Models\Items;

use App\Services\Items\Search\ItemSearchDocuments;
use Illuminate\Database\Eloquent\Attributes\Table;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Engines\Engine;

/** Read-only Scout projection. Item itself keeps its PostgreSQL search engine. */
#[Table('items')]
class IndexedItem extends Item
{
    public function searchableUsing(): Engine
    {
        return app(EngineManager::class)->engine('meilisearch');
    }

    public function searchableAs(): string
    {
        return config('item_search.index');
    }

    public function toSearchableArray(): array
    {
        return app(ItemSearchDocuments::class)->documentFor($this);
    }
}
