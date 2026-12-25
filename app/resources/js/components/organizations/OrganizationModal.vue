<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import SchemaFormDialog from '@/components/forms/SchemaFormDialog.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import { store, update } from '@/routes/organizations';
import type { OrganizationCopy, OrganizationRow } from '@/types/organizations';
import { themeValue } from '@/types/theme';
import type { FormSchemas, SchemaValues } from '@/types/form-schema';

const props = defineProps<{
    organization: OrganizationRow | null;
    detail?: boolean;
    copy: OrganizationCopy;
    iconCopy: IconPickerCopy;
    formSchemas: FormSchemas;
}>();
const open = defineModel<boolean>('open', { required: true });
const page = usePage();
const mode = computed(() => (props.organization ? 'edit' : 'create'));
const url = computed(() =>
    props.organization
        ? update.url(
              props.organization.id,
              props.detail ? { query: { detail: 1 } } : undefined,
          )
        : store.url(),
);
const values = computed<SchemaValues>(() => ({
    name: props.organization?.name ?? '',
    description: props.organization?.description ?? '',
    icon: props.organization?.icon ?? 'building-2',
    logo: props.organization?.logo ?? '',
    theme: themeValue(props.organization?.theme),
    qr_logo: props.organization?.qrLogo ?? '',
}));
const logoCopy = computed(() => ({
    choose: props.copy.logo_choose,
    remove: props.copy.logo_remove,
    invalid: props.copy.invalid_logo,
}));
</script>

<template>
    <SchemaFormDialog
        v-model:open="open"
        :schema="formSchemas[mode]"
        :mode="mode"
        :initial-values="values"
        :url="url"
        :method="organization ? 'patch' : 'post'"
        :title="organization ? copy.edit : copy.add"
        :description="organization?.displayName ?? copy.description"
        icon="building-2"
        icon-field="icon"
        id-prefix="organization"
        :cancel-label="copy.cancel"
        :submit-label="copy.save"
        :action-icon="organization ? 'check' : 'plus'"
        :icon-copy="iconCopy"
        :logo-copy="logoCopy"
        :theme-fallback="page.props.workspace?.theme?.globalEffective"
    />
</template>
