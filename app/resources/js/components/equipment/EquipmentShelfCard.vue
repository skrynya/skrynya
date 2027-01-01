<script setup lang="ts">
import EntityQrButton from '@/components/stickers/EntityQrButton.vue';
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/equipments/shelves';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import type { EquipmentContext, EquipmentShelf } from '@/types/equipment';
import type { DimensionValue } from '@/types/measurements';

defineProps<{
    shelf: EquipmentShelf;
    context: EquipmentContext;
    equipmentId: number;
}>();
const emit = defineEmits<{ edit: []; remove: [] }>();
</script>
<template>
    <div class="flex min-w-0 items-center gap-3 rounded-lg border bg-card p-3">
        <DynamicIcon name="shelving-unit" class="size-5 text-brand" />
        <div class="min-w-0 flex-1">
            <Link
                :href="
                    show.url({
                        organization: context.organization.id,
                        equipment: equipmentId,
                        shelf: shelf.id,
                    })
                "
                class="text-sm font-medium hover:text-brand"
                >{{ shelf.name }}</Link
            >
            <DimensionSummary
                :value="shelf.edit.dimension as DimensionValue | null"
            />
            <div
                v-if="shelf.itemsCount != null || shelf.containersCount != null"
                class="mt-2 flex flex-wrap items-center gap-1.5"
            >
                <Badge v-if="shelf.itemsCount != null" variant="outline">
                    <DynamicIcon name="package" class="size-3.5" />
                    {{ __('equipment.shelf_items_count') }}:
                    {{ shelf.itemsCount }}
                </Badge>
                <Badge v-if="shelf.containersCount != null" variant="outline">
                    <DynamicIcon name="box" class="size-3.5" />
                    {{ __('equipment.shelf_containers_count') }}:
                    {{ shelf.containersCount }}
                </Badge>
            </div>
        </div>
        <EntityQrButton
            v-if="context.organization.id"
            compact
            :organization-id="context.organization.id"
            :record="{ type: 'shelf', id: shelf.id }"
        />
        <DirectoryRowActions
            v-if="context.canEditShelf || context.canDeleteShelf"
            :name="shelf.name"
            :editable="context.canEditShelf"
            :deletable="context.canDeleteShelf"
            compact
            @edit="emit('edit')"
            @remove="emit('remove')"
        />
    </div>
</template>
