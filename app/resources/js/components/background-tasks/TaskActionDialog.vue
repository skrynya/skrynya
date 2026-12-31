<script setup lang="ts">
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaFieldRenderer from '@/components/forms/SchemaFieldRenderer.vue';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type { SchemaField, SchemaValues } from '@/types/form-schema';
import { __ } from '@/composables/useTranslation';

defineProps<{
    actionLabel: string;
    actionName: string;
    busy: boolean;
    supported: boolean;
    fields: SchemaField[];
    iconCopy: IconPickerCopy;
    error: string | null;
}>();
const open = defineModel<boolean>('open', { required: true });
const parameters = defineModel<SchemaValues>('parameters', { required: true });
defineEmits<{ submit: [] }>();
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="actionLabel"
        :description="actionName"
        icon="clipboard-check"
        :cancel-label="__('access.cancel')"
        :submit-label="actionLabel"
        :busy="busy"
        :submit-disabled="!supported"
        @submit="$emit('submit')"
    >
        <SchemaFieldRenderer
            v-for="field in fields"
            :id="'task-' + field.key"
            :key="field.key"
            :field="field"
            :icon-copy="iconCopy"
            v-model="parameters[field.key]"
            :disabled="busy"
        />
        <p v-if="!supported" role="alert" class="text-sm text-error-text">
            {{ __('background_tasks.unsupported') }}
        </p>
        <p v-if="error" role="alert" class="text-sm text-error-text">
            {{ __('background_tasks.errors.' + error) }}
        </p>
        <p
            v-if="!fields.length && !error"
            class="text-sm text-muted-foreground"
        >
            {{ __('background_tasks.confirm') }}
        </p>
    </FormDialog>
</template>
