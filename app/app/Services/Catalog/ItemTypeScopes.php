<?php

namespace App\Services\Catalog;

use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use Illuminate\Validation\ValidationException;

/** Keep the legacy code-based attribute scope in sync with its normalized pivot. */
final class ItemTypeScopes
{
    public static function inUse(ItemType $type): bool
    {
        return $type->customAttributes()->exists() || CustomAttribute::query()->where('organization_id', $type->organization_id)
            ->whereJsonContains('item_types', $type->code)->exists();
    }

    /** @param list<int>|null $ids */
    public static function sync(ItemType $type, ?array $ids, string $oldCode): void
    {
        if ($ids === null && ($oldCode === '' || $oldCode === $type->code)) {
            return;
        }
        $linked = $type->customAttributes()->pluck('custom_attributes.id')->all();
        $attributes = CustomAttribute::query()->where('organization_id', $type->organization_id)
            ->where(fn ($q) => $q->whereIn('id', [...$linked, ...($ids ?? [])])->orWhereJsonContains('item_types', $oldCode))
            ->orderBy('id')->lockForUpdate()->get();
        foreach ($attributes as $attribute) {
            $codes = $attribute->item_types ?? [];
            $wasLinked = in_array($attribute->id, $linked, true) || in_array($oldCode, $codes, true);
            $legacyOnly = ! in_array($attribute->id, $linked, true) && in_array($oldCode, $codes, true);
            $willLink = $ids === null ? $wasLinked : $legacyOnly || in_array($attribute->id, $ids, true);
            if ($wasLinked !== $willLink && $attribute->isVariantAxis()) {
                throw ValidationException::withMessages(['custom_attribute_ids' => __('custom_attribute.in_use')]);
            }
            $codes = array_values(array_diff($codes, [$oldCode, $type->code]));
            if ($willLink) {
                $codes[] = $type->code;
            }
            $attribute->item_types = $codes ?: null;
            $attribute->save();
        }
        if ($ids !== null) {
            $type->customAttributes()->syncWithPivotValues($ids, ['organization_id' => $type->organization_id]);
        }
    }
}
