<script setup lang="ts">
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
        label: 'Name',
        type: 'text',
        autocomplete: 'name',
        placeholder: 'Full name',
        autofocus: true,
    },
    {
        name: 'email',
        label: 'Email address',
        type: 'email',
        autocomplete: 'email',
        placeholder: 'email@example.com',
    },
    {
        name: 'password',
        label: 'Password',
        type: 'password',
        autocomplete: 'new-password',
        placeholder: 'Password',
    },
    {
        name: 'password_confirmation',
        label: 'Confirm password',
        type: 'password',
        autocomplete: 'new-password',
        placeholder: 'Confirm password',
    },
] as const;

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Enter your details below to create your account',
    },
});
</script>

<template>
    <Head title="Register" />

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
                <Spinner v-if="processing" />
                Create account
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="6"
                >Log in</TextLink
            >
        </div>
    </Form>
</template>
