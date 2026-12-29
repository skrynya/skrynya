<script setup lang="ts">
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import type {
    EquipmentContext,
    EquipmentRow,
    EquipmentSection,
    EquipmentShelf,
} from '@/types/equipment';
import type { SchemaValues } from '@/types/form-schema';
import type { EquipmentStructureTarget } from './useEquipmentStructureDialog';

defineProps<{
    context: EquipmentContext;
    equipment: EquipmentRow;
    target: EquipmentStructureTarget;
    row: EquipmentSection | EquipmentShelf | null;
    mode: 'create' | 'edit';
    initial: SchemaValues;
    url: string;
}>();
const open = defineModel<boolean>('open', { required: true });
const deleteDefinition = {
    titleKey: 'equipment.delete_title',
    descriptionKey: 'equipment.delete_confirm',
    noticeKeys: ['equipment.delete_notice'],
    icon: 'trash-2',
    confirmLabelKey: 'access.delete',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
</script>
<template>
    <DeleteConfirmationDialog
        v-if="target.removing && row"
        v-model:open="open"
        :definition="deleteDefinition"
        :name="row.name"
        :url="url"
    />
    <SchemaFormDialog
        v-else-if="context.structureSchemas"
        v-model:open="open"
        :schema="context.structureSchemas[target.kind][mode]"
        :mode="mode"
        :initial-values="initial"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__('equipment.' + (row ? 'edit_' : 'add_') + target.kind)"
        :description="equipment.name"
        :icon="target.kind === 'section' ? 'layers' : 'shelving-unit'"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="equipment-structure"
    />
</template>
