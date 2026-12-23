<script setup lang="ts">
import { computed } from 'vue';
import InputField from '@/components/forms/InputField.vue';
import { useOnboardingContext } from '../context';

const { state, copy, setup } = useOnboardingContext();

const accountFields = computed(
    () =>
        [
            {
                field: 'name',
                id: 'setup-name',
                type: 'text',
                label: copy.value.name,
                placeholder: copy.value.name_placeholder,
                autocomplete: 'off',
            },
            {
                field: 'email',
                id: 'setup-email',
                type: 'email',
                label: copy.value.email,
                placeholder: 'email@example.com',
                autocomplete: 'off',
            },
            {
                field: 'password',
                id: 'setup-password',
                type: 'password',
                label: copy.value.password,
                placeholder: copy.value.password,
                autocomplete: 'new-password',
            },
            {
                field: 'password_confirmation',
                id: 'setup-confirmation',
                type: 'password',
                label: copy.value.password_confirmation,
                placeholder: copy.value.confirmation_placeholder,
                autocomplete: 'new-password',
            },
        ] as const,
);
</script>

<template>
    <InputField
        v-for="{ field, ...config } in accountFields"
        :key="field"
        v-model="state.account[field]"
        v-bind="config"
        :required="!!setup"
        :show-label="
            config.type === 'password' ? copy.show_password : undefined
        "
        :hide-label="
            config.type === 'password' ? copy.hide_password : undefined
        "
        class="h-11"
    />
</template>
