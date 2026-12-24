<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'auth_ui.reset',
        description: 'auth_ui.reset_description',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
const passwordFields = [
    { name: 'password', label: 'profile.password', autofocus: true },
    { name: 'password_confirmation', label: 'security.confirm_password' },
] as const;
</script>

<template>
    <Head :title="__('auth_ui.reset')" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <InputField
                :label="__('profile.email')"
                :error="errors.email"
                error-class="mt-2"
                id="email"
                type="email"
                name="email"
                autocomplete="email"
                v-model="inputEmail"
                class="mt-1 block w-full"
                readonly
            />

            <InputField
                v-for="field in passwordFields"
                :key="field.name"
                v-bind="field"
                :label="__(field.label)"
                :id="field.name"
                :error="errors[field.name]"
                :placeholder="__(field.label)"
                :passwordrules="passwordRules"
                type="password"
                autocomplete="new-password"
                class="mt-1 block w-full"
            />

            <Button
                type="submit"
                class="mt-4 w-full"
                :disabled="processing"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />{{ __('auth_ui.reset') }}</Button
            >
        </div>
    </Form>
</template>
