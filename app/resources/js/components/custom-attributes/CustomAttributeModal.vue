<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/custom-attributes';
import type {
    AttributeDirectoryProps,
    CustomAttributeRow,
} from '@/types/custom-attributes';
import type { SchemaValues } from '@/types/form-schema';

const props = defineProps<{
    context: AttributeDirectoryProps;
    row: CustomAttributeRow | null;
    removing: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const initial = computed<SchemaValues>(
    () =>
        props.row?.edit ?? {
            name: '',
            code: '',
            type: 'text',
            description: '',
            default_value: null,
            icon: 'sliders-horizontal',
            is_required: false,
            is_filterable: true,
            is_searchable: true,
            is_active: true,
            sort_order: 0,
            min: null,
            max: null,
            step: null,
            unit_of_measurement_id: null,
            options: [],
            category_ids: [],
            tag_ids: [],
            item_type_ids: [],
        },
);
const url = computed(() => {
    const organization = props.context.organization.id;
    if (!props.row) return store.url(organization);
    const args = { organization, attribute: props.row.id };
    return props.removing ? destroy.url(args) : update.url(args);
});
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
        v-else-if="
            !removing && (row ? context.canEdit && row.edit : context.canCreate)
        "
        v-model:open="open"
        :schema="context.formSchemas[mode]"
        :mode="mode"
        :initial-values="initial"
        :translation-fields="context.translationFields"
        :initial-translations="row?.editTranslations ?? {}"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__('custom_attribute.' + (row ? 'edit_title' : 'create_title'))"
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? 'sliders-horizontal'"
        icon-field="icon"
        :icon-copy="context.iconCopy"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="custom-attribute"
        wide
    />
</template>
