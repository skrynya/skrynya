<?php

namespace App\Services\Containers;

use App\Models\Items\Item;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class ContainerDraft
{
    private static function key(Request $request, Organization $org): string
    {
        return 'container_drafts.'.$request->user()->getAuthIdentifier().'.'.$org->id;
    }

    /** @return list<int> */
    public static function ids(Request $request, Organization $org): array
    {
        return array_values($request->session()->get(self::key($request, $org), []));
    }

    /** @param list<int> $itemIds */
    public static function select(Request $request, Organization $org, array $itemIds, bool $selected): void
    {
        $ids = self::ids($request, $org);
        if ($selected) {
            // Selection is catalogue-wide, not a reservation of physical stock.
            // The container writer independently validates eligibility, quantity and identities.
            $matching = Item::query()->forOrganization($org)->whereKey($itemIds)->count();
            abort_unless($matching === count($itemIds), 404);
            $ids = array_values(array_unique([...$ids, ...$itemIds]));
            if (count($ids) > ContainerContents::LIMIT) {
                throw ValidationException::withMessages(['item' => __('container.draft_limit')]);
            }
        } else {
            // A deleted/stale item can still be removed from the user's selection.
            $ids = array_values(array_diff($ids, $itemIds));
        }
        $request->session()->put(self::key($request, $org), $ids);
    }

    public static function validateSelection(Request $request, Organization $org): void
    {
        $values = $request->validate(['contents' => ['required', 'array', 'list', 'min:1', 'max:'.ContainerContents::LIMIT], 'contents.*.item_id' => ['required', new ShortflakeId, 'distinct']]);
        $ids = array_map('intval', array_column($values['contents'], 'item_id'));
        $selected = self::ids($request, $org);
        if (count($ids) !== count($selected) || array_diff($ids, $selected) !== []) {
            throw ValidationException::withMessages(['contents' => __('container.draft_changed')]);
        }
    }

    public static function clear(Request $request, Organization $org): void
    {
        $request->session()->forget(self::key($request, $org));
    }
}
