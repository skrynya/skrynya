<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import { __ } from '@/composables/useTranslation';
import { update, destroy, storeIcon } from '@/routes/system-settings/catalog';
import type {
    ReferenceRow,
    ReferenceEditSchema,
    ReferenceSort,
} from '@/types/system-settings';

const props = defineProps<{
    row: ReferenceRow | null;
    section: string;
    removing: boolean;
    creating: boolean;
    schema: ReferenceEditSchema | null;
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy | null;
    search: string;
    sort: ReferenceSort;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.creating ? 'create' : 'edit'));
const schema = computed(() =>
    props.creating || props.row?.edit ? props.schema : null,
);
const values = computed(() =>
    props.creating ? { name: '' } : (props.row?.edit?.values ?? {}),
);
const translations = computed(() =>
    props.creating ? {} : (props.row?.edit?.translations ?? {}),
);
const title = computed(() =>
    __('system_settings.dialogs.' + props.section + '.' + mode.value),
);
const url = computed(() => {
    const options = { query: { search: props.search, sort: props.sort } };
    if (props.creating) return storeIcon.url(options);
    if (!props.row) return '';
    const args = { section: props.section, record: props.row.id };
    return props.removing
        ? destroy.url(args, options)
        : update.url(args, options);
});
</script>

<template>
    <DeleteConfirmationDialog
        v-if="removing && row && deleteDialog"
        v-model:open="open"
        :definition="deleteDialog"
        :name="row.name"
        :url="url"
    />
    <SchemaFormDialog
        v-else-if="!removing && (creating || row)"
        v-model:open="open"
        :schema="schema"
        :mode="mode"
        :initial-values="values"
        :translation-fields="schema?.translations"
        :initial-translations="translations"
        payload-mode="nested"
        :url="url"
        :method="creating ? 'post' : 'patch'"
        :title="title"
        :description="row?.name ?? ''"
        :icon="creating ? 'plus' : 'pencil'"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :icon-copy="iconCopy"
        id-prefix="reference"
        wide
    />
</template>
