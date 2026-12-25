<script setup lang="ts">
import { computed } from 'vue';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { __ } from '@/composables/useTranslation';
import { store, update, destroy } from '@/routes/locations';
import type { LocationContext, LocationRow } from '@/types/locations';
import type { SchemaValues } from '@/types/form-schema';

const props = defineProps<{
    context: LocationContext;
    row: LocationRow | null;
    removing: boolean;
    detail?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const schema = computed(() =>
    props.row && !props.row.edit ? null : props.context.formSchemas[mode.value],
);
const values = computed<SchemaValues>(
    () =>
        props.row?.edit?.values ?? {
            name: '',
            code: '',
            type: 'internal',
            icon: 'map-pin',
            location: null,
            description: null,
            is_active: true,
            image: null,
            image_header: null,
        },
);
const url = computed(() => {
    const organization = props.context.organization.id;
    if (!props.row) return store.url(organization);
    const args = { organization, location: props.row.id };
    return props.removing
        ? destroy.url(args)
        : update.url(args, { query: { detail: props.detail ? 1 : undefined } });
});
const photoCopy = computed(() => ({
    choose: __('location.choose_image'),
    remove: __('location.remove_image'),
    invalid: __('location.invalid_image'),
}));
</script>

<template>
    <DeleteConfirmationDialog
        v-if="removing && row && context.canDelete && context.deleteDialog"
        v-model:open="open"
        :definition="context.deleteDialog"
        :name="row.name"
        :url="url"
    />
    <SchemaFormDialog
        v-else-if="!removing && (row ? context.canEdit : context.canCreate)"
        v-model:open="open"
        :schema="schema"
        :mode="mode"
        :initial-values="values"
        :translation-fields="context.translationFields"
        :initial-translations="row?.edit?.translations ?? {}"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.imageHeader ?? null,
        }"
        payload-mode="nested"
        :url="url"
        :method="row ? 'patch' : 'post'"
        :title="__('location.' + (row ? 'edit_title' : 'create_title'))"
        :description="row?.name ?? context.organization.name"
        icon="map-pin"
        icon-field="icon"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :icon-copy="context.iconCopy"
        :logo-copy="photoCopy"
        id-prefix="location"
        wide
    />
</template>
