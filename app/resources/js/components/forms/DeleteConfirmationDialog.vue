<script setup lang="ts">
import { computed, useId, useTemplateRef, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from './FormDialog.vue';
import InputField from './InputField.vue';
import { __ } from '@/composables/useTranslation';
import type { DeleteConfirmation } from '@/types/delete-confirmation';

const props = withDefaults(
    defineProps<{
        definition: DeleteConfirmation;
        name: string;
        url: string;
        payload?: Record<string, string | number | boolean | null>;
        wide?: boolean;
        submitTestId?: string;
    }>(),
    {
        payload: () => ({}),
        wide: true,
    },
);
const open = defineModel<boolean>('open', { required: true });
const form = useForm({ password: '' });
const passwordInput = useTemplateRef('passwordInput');
const id = useId();
const needsPassword = computed(() =>
    Boolean(props.definition.passwordLabelKey),
);
const canSubmit = computed(
    () => !!props.url && (!needsPassword.value || form.password.length > 0),
);
const otherErrors = computed(() =>
    Object.fromEntries(
        Object.entries(form.errors).filter(
            ([key]) => !needsPassword.value || key !== 'password',
        ),
    ),
);
const title = computed(() =>
    __(props.definition.titleKey, { name: props.name }),
);
const description = computed(() =>
    __(props.definition.descriptionKey, { name: props.name }),
);

watch(open, () => form.resetAndClearErrors(), { immediate: true });

function submit() {
    if (!open.value || form.processing || !canSubmit.value) return;
    form.transform(({ password }) => ({
        ...props.payload,
        ...(needsPassword.value ? { password } : {}),
    })).delete(props.url, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
        onError: () => passwordInput.value?.focus(),
        onFinish: () => {
            form.password = '';
        },
    });
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="title"
        :description="description"
        :icon="definition.icon"
        :cancel-label="__(definition.cancelLabelKey)"
        :submit-label="__(definition.confirmLabelKey)"
        action-icon="trash-2"
        :busy="form.processing"
        :submit-disabled="!canSubmit"
        :submit-test-id="submitTestId"
        destructive
        :wide="wide"
        @submit="submit"
    >
        <p
            v-for="notice in definition.noticeKeys"
            :key="notice"
            class="text-sm text-muted-foreground"
        >
            {{ __(notice, { name }) }}
        </p>
        <InputField
            v-if="definition.passwordLabelKey"
            ref="passwordInput"
            :id="id + '-password'"
            :label="__(definition.passwordLabelKey)"
            :placeholder="__(definition.passwordLabelKey)"
            :model-value="form.password"
            :error="form.errors.password"
            type="password"
            autocomplete="current-password"
            required
            :disabled="form.processing"
            @update:model-value="form.password = String($event)"
        />
        <p
            v-for="(error, key) in otherErrors"
            :key="key"
            class="text-sm text-destructive"
            role="alert"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
