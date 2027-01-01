<script setup lang="ts">
import { computed } from 'vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/serial-numbers';
import type { SerialContext, SerialRow } from '@/types/serial-numbers';

const props = defineProps<{
    context: SerialContext;
    row: SerialRow | null;
    removing?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const target = computed(() => ({
    organization: props.context.organization.id,
    serial: props.row?.id ?? 0,
}));
</script>
<template>
    <DeleteConfirmationDialog
        v-if="removing && row && context.deleteDialog"
        v-model:open="open"
        :definition="context.deleteDialog"
        :name="row.serial_number"
        :url="destroy.url(target)"
    />
    <SchemaFormDialog
        v-else-if="context.formSchema"
        v-model:open="open"
        :schema="context.formSchema"
        :mode="row ? 'edit' : 'create'"
        :initial-values="context.initialValues"
        :url="row ? update.url(target) : store.url(context.organization.id)"
        :method="row ? 'patch' : 'post'"
        :title="__(row ? 'serial_number.edit' : 'serial_number.create')"
        :description="row?.item.name ?? context.organization.name"
        :logo-copy="context.logoCopy"
        :media-previews="{ image: row?.image ?? null }"
        :only-changed="!!row"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        icon="hash"
        id-prefix="serial-number"
        wide
    />
</template>
