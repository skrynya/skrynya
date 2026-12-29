<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import EquipmentShelfCard from './EquipmentShelfCard.vue';
import { __ } from '@/composables/useTranslation';
import type {
    EquipmentContext,
    EquipmentSection,
    EquipmentShelf,
} from '@/types/equipment';
import type { DimensionValue } from '@/types/measurements';

defineProps<{
    section: EquipmentSection;
    context: EquipmentContext;
    equipmentId: number;
}>();
const emit = defineEmits<{
    edit: [];
    remove: [];
    'add-shelf': [];
    'edit-shelf': [shelf: EquipmentShelf];
    'remove-shelf': [shelf: EquipmentShelf];
}>();
</script>
<template>
    <article class="overflow-hidden rounded-lg border">
        <header
            class="flex flex-wrap items-center justify-between gap-2 bg-muted/40 p-4"
        >
            <div>
                <h3 class="font-semibold">{{ section.name }}</h3>
                <DimensionSummary
                    :value="section.edit.dimension as DimensionValue | null"
                />
            </div>
            <div class="flex items-center gap-2">
                <Button
                    v-if="context.canCreateShelf"
                    variant="outline"
                    size="sm"
                    @click="emit('add-shelf')"
                    ><DynamicIcon name="plus" />{{
                        __('equipment.add_shelf')
                    }}</Button
                >
                <DirectoryRowActions
                    v-if="context.canEdit"
                    :name="section.name"
                    :editable="true"
                    :deletable="section.shelves.length === 0"
                    compact
                    @edit="emit('edit')"
                    @remove="emit('remove')"
                />
            </div>
        </header>
        <div
            v-if="section.shelves.length"
            class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3"
        >
            <EquipmentShelfCard
                v-for="shelf in section.shelves"
                :key="shelf.id"
                :shelf="shelf"
                :context="context"
                :equipment-id="equipmentId"
                @edit="emit('edit-shelf', shelf)"
                @remove="emit('remove-shelf', shelf)"
            />
        </div>
    </article>
</template>
