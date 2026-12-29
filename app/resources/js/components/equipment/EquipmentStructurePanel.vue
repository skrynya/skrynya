<script setup lang="ts">
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentScene,
} from '@/types/equipment';
import EquipmentSectionCard from './EquipmentSectionCard.vue';
import EquipmentStructureDialog from './EquipmentStructureDialog.vue';
import { useEquipmentStructureDialog } from './useEquipmentStructureDialog';

const props = defineProps<{
    context: EquipmentContext;
    equipment: EquipmentRow;
    scene: EquipmentScene;
}>();
const { open, target, row, mode, initial, url, editSection, editShelf } =
    useEquipmentStructureDialog(props);
</script>
<template>
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold">{{ __('equipment.structure') }}</h2>
            <Button
                v-if="context.canEdit"
                variant="outline"
                size="sm"
                @click="editSection()"
                ><DynamicIcon name="plus" />{{
                    __('equipment.add_section')
                }}</Button
            >
        </div>
        <p
            v-if="!scene.sections.length"
            class="rounded-lg border border-dashed p-6 text-sm text-muted-foreground"
        >
            {{ __('equipment.no_sections') }}
        </p>
        <EquipmentSectionCard
            v-for="section in scene.sections"
            :key="section.id"
            :section="section"
            :context="context"
            :equipment-id="equipment.id"
            @edit="editSection(section)"
            @remove="editSection(section, true)"
            @add-shelf="editShelf(section)"
            @edit-shelf="editShelf(section, $event)"
            @remove-shelf="editShelf(section, $event, true)"
        />
    </div>
    <EquipmentStructureDialog
        v-model:open="open"
        :context="context"
        :equipment="equipment"
        :target="target"
        :row="row"
        :mode="mode"
        :initial="initial"
        :url="url"
    />
</template>
