<?php

namespace App\Onboarding;

use App\Models\Items\Category;
use App\Models\Items\CustomAttribute;
use App\Models\Items\ItemType;
use Skrynya\Laravel\Onboarding\Services\ModelPresetRegistry;

final readonly class CustomAttributePresetWriter
{
    public function __construct(private ModelPresetRegistry $registry) {}

    public function apply(array $record, string $connection, int $organizationId): void
    {
        $attribute = CustomAttribute::on($connection)->where('organization_id', $organizationId)->firstOrNew(['code' => $record['code']]);
        if ($attribute->exists) {
            return;
        }

        $attribute->fill($record)->forceFill(['organization_id' => $organizationId])->save();
        $codes = $record['item_types'] ?? [];
        // Both original JSON files may declare a type-to-attribute link.
        foreach ($this->registry->forKey(ItemCatalogStep::KEY) as $preset) {
            if ($preset->model !== ItemType::class) {
                continue;
            }
            foreach ($preset->catalog()->all($preset->group) as $type) {
                if (in_array($record['code'], $type['custom_attributes'] ?? [], true)) {
                    $codes[] = $type['code'];
                }
            }
        }

        $types = ItemType::on($connection)->where('organization_id', $organizationId)->whereIn('code', array_unique($codes))->pluck('id');
        foreach ($types as $id) {
            $attribute->applicableItemTypes()->attach($id, ['organization_id' => $organizationId]);
        }

        // Only link categories that were selected and created for this organization.
        if (! empty($record['categories'])) {
            foreach (Category::on($connection)->where('organization_id', $organizationId)->get() as $category) {
                if (in_array($category->name, $record['categories'], true) || in_array($category->getTranslation('name', 'uk'), $record['categories'], true)) {
                    $attribute->categories()->attach($category->id, ['organization_id' => $organizationId]);
                }
            }
        }
        // Tag declarations remain in the shipped JSON until the tags catalog is migrated.
    }
}
