<?php

namespace App\Services\Search;

use App\Jobs\RefreshEntitySearchIndex;
use App\Models\Storage\EquipmentSection;
use App\Services\Items\Search\ItemSearchCandidates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;

final class EntitySearchEvents
{
    public static function register(): void
    {
        foreach (['saved', 'deleted'] as $event) {
            Event::listen('eloquent.'.$event.': *', function (string $event, array $payload): void {
                if (! ItemSearchCandidates::enabled() || ! ($payload[0] ?? null) instanceof Model) {
                    return;
                }
                $model = $payload[0];
                if ($model instanceof EquipmentSection && $model->wasChanged(['section', 'friendly_name', 'translations'])) {
                    $model->shelfs()->select('id')->chunkById(100, function ($shelves): void {
                        foreach ($shelves as $shelf) {
                            RefreshEntitySearchIndex::dispatch('shelves', $shelf->id)->afterCommit();
                        }
                    });
                }
                foreach (SearchEntities::all() as $entity) {
                    if ($model::class === $entity->model) {
                        RefreshEntitySearchIndex::dispatch($entity->key, $model->getKey())->afterCommit();

                        break;
                    }
                }
            });
        }
    }
}
