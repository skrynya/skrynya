<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { show } from '@/routes/equipments';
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
                    show.url(
                        {
                            organization: context.organization.id,
                            equipment: equipmentId,
                        },
                        {
                            query: {
                                section: 'layout',
                                surface: 'shelf:' + shelf.id,
                            },
                        },
                    )
                "
                class="text-sm font-medium hover:text-brand"
                >{{ shelf.name }}</Link
            >
            <DimensionSummary
                :value="shelf.edit.dimension as DimensionValue | null"
            />
        </div>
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
