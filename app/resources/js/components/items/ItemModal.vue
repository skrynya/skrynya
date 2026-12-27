<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/items';
import type { ItemContext, ItemRow } from '@/types/items';
import { additionalInformationSchema } from './itemAdditionalInformation';
import { withManualAttributeFields } from './itemManualAttributes';

const props = defineProps<{
    context: ItemContext;
    row: ItemRow | null;
    removing: boolean;
    addingInformation?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const schema = computed(() =>
    props.addingInformation
        ? additionalInformationSchema(
              props.context.formSchemas.edit,
              props.row?.edit,
          )
        : withManualAttributeFields(
              props.context.formSchemas[mode.value],
              props.context.manualAttributeFields ?? [],
              props.row,
          ),
);
const url = computed(() => {
    const organization = props.context.organization.id;
    if (!props.row) return store.url(organization);
    const params = { organization, item: props.row.id };
    return props.removing ? destroy.url(params) : update.url(params);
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
        :schema="schema"
        :only-changed="addingInformation"
        :mode="mode"
        :initial-values="row?.edit ?? context.initialValues"
        :translation-fields="addingInformation ? [] : context.translationFields"
        :initial-translations="row?.editTranslations ?? {}"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="
            __(
                addingInformation
                    ? 'item.add_information'
                    : row
                      ? 'item.edit_title'
                      : 'item.create_title',
            )
        "
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? 'package'"
        icon-field="icon"
        :icon-copy="context.iconCopy"
        :logo-copy="context.logoCopy"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.imageHeader ?? null,
        }"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="item"
        wide
    />
</template>
