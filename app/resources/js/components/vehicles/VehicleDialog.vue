<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import { store, update } from '@/routes/vehicles';
import type { VehicleContext, VehicleRow } from '@/types/vehicles';
const props = defineProps<{
    context: VehicleContext;
    row: VehicleRow | null;
    detail?: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const mode = computed(() => (props.row ? 'edit' : 'create'));
const href = computed(() =>
    props.row
        ? update.url(
              {
                  organization: props.context.organization.id,
                  vehicle: props.row.id,
              },
              { query: { detail: props.detail ? 1 : undefined } },
          )
        : store.url(props.context.organization.id),
);
</script>
<template>
    <SchemaFormDialog
        v-if="row ? context.canEdit && row.edit : context.canCreate"
        v-model:open="open"
        :mode="mode"
        :schema="context.formSchemas[mode]"
        :initial-values="row?.edit ?? { name: '', icon: 'car' }"
        :only-changed="!!row"
        :translation-fields="context.translationFields"
        :initial-translations="row?.editTranslations ?? {}"
        :url="href"
        :method="row ? 'patch' : 'post'"
        :title="__('vehicle.' + (row ? 'edit' : 'create'))"
        :description="row?.name ?? context.organization.name"
        :icon="row?.icon ?? 'car'"
        icon-field="icon"
        :icon-copy="context.iconCopy"
        :logo-copy="{
            choose: __('location.choose_image'),
            remove: __('location.remove_image'),
            invalid: __('location.invalid_image'),
        }"
        :media-previews="{
            image: row?.image ?? null,
            image_header: row?.image_header ?? null,
        }"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        id-prefix="vehicle"
    />
</template>
