<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

const fields = [
    {
        name: 'name',
        label: 'profile.name',
        type: 'text',
        autocomplete: 'name',
        placeholder: 'profile.name_placeholder',
        autofocus: true,
    },
    {
        name: 'email',
        label: 'profile.email',
        type: 'email',
        autocomplete: 'email',
        placeholder: 'email@example.com',
    },
    {
        name: 'password',
        label: 'profile.password',
        type: 'password',
        autocomplete: 'new-password',
        placeholder: 'profile.password',
    },
    {
        name: 'password_confirmation',
        label: 'security.confirm_password',
        type: 'password',
        autocomplete: 'new-password',
        placeholder: 'security.confirm_password',
    },
] as const;

defineOptions({
    layout: {
        title: 'auth_ui.register_title',
        description: 'auth_ui.register_description',
    },
});
</script>

<template>
    <Head :title="__('auth_ui.register')" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <InputField
                v-for="(field, index) in fields"
                :key="field.name"
                v-bind="field"
                :label="__(field.label)"
                :placeholder="__(field.placeholder)"
                :id="field.name"
                :error="errors[field.name]"
                :tabindex="index + 1"
                :passwordrules="
                    field.type === 'password' ? passwordRules : undefined
                "
                required
            />

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="5"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />{{
                    __('auth_ui.create_account')
                }}</Button
            >
        </div>

        <div class="text-center text-sm text-muted-foreground">
            {{ __('auth_ui.already_account')
            }}<TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="6"
                >{{ __('auth_ui.login') }}</TextLink
            >
        </div>
    </Form>
</template>
