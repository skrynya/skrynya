<script setup lang="ts">
import { computed, watch } from 'vue';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import DimensionSummary from '@/components/DimensionSummary.vue';
import EquipmentModal from '@/components/equipment/EquipmentModal.vue';
import EquipmentDetails from '@/components/equipment/EquipmentDetails.vue';
import { equipmentDetailConfig } from '@/components/equipment/equipmentDetailPresentation';
import { useDirectoryEditor } from '@/components/directory/useDirectoryEditor';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/equipments';
import type { EquipmentDetailProps, EquipmentRow } from '@/types/equipment';

const props = defineProps<EquipmentDetailProps>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'equipments', href: index() }] },
});
const config = computed(() => equipmentDetailConfig(props, __));
const { editor, showEditor } = useDirectoryEditor<EquipmentRow>(props);
watch(
    () => props.equipment.id,
    () => {
        editor.open = false;
        editor.row = null;
        editor.removing = false;
    },
    { flush: 'sync' },
);
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: props.organization.id,
            record: { type: 'equipment', id: props.equipment.id },
        }"
        @edit="showEditor(equipment)"
        @remove="showEditor(equipment, true)"
    >
        <template #header
            ><DimensionSummary :value="equipment.dimension"
        /></template>
        <template #section="{ active }"
            ><EquipmentDetails v-bind="props" :active="active"
        /></template>
        <template #dialogs>
            <EquipmentModal
                v-model:open="editor.open"
                :context="props"
                :row="editor.row"
                :removing="editor.removing"
            />
        </template>
    </EntityDetailsPage>
</template>
