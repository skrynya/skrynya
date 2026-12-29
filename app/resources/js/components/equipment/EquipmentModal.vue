<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/equipments';
import type { EquipmentContext, EquipmentRow } from '@/types/equipment';
const props = defineProps<{
    context: EquipmentContext;
    row: EquipmentRow | null;
    removing: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const url = computed(() =>
    props.row
        ? props.removing
            ? destroy.url({
                  organization: props.context.organization.id,
                  equipment: props.row.id,
              })
            : update.url({
                  organization: props.context.organization.id,
                  equipment: props.row.id,
              })
        : store.url(props.context.organization.id),
);
</script>
<template>
    <DeleteConfirmationDialog
        v-if="removing && row && context.deleteDialog"
        v-model:open="open"
        :definition="context.deleteDialog"
        :name="row.name"
        :url="url"
    />
    <SchemaFormDialog
        v-else-if="!removing && (row ? context.canEdit : context.canCreate)"
        v-model:open="open"
        :schema="context.formSchemas[mode]"
        :mode="mode"
        :initial-values="row?.edit ?? context.initialValues"
        :initial-translations="row?.editTranslations ?? {}"
        :translation-fields="context.translationFields"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.imageHeader ?? null,
        }"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__('equipment.' + (row ? 'edit_title' : 'create_title'))"
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? 'archive'"
        icon-field="icon"
        :icon-copy="context.iconCopy"
        :logo-copy="context.logoCopy"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="equipment"
    />
</template>
