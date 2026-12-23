<script setup lang="ts">
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Reset password',
        description: 'Please enter your new password below',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);
const passwordFields = [
    { name: 'password', label: 'Password', autofocus: true },
    { name: 'password_confirmation', label: 'Confirm password' },
] as const;
</script>

<template>
    <Head title="Reset password" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
    >
        <div class="grid gap-6">
            <InputField
                label="Email"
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
                :id="field.name"
                :error="errors[field.name]"
                :placeholder="field.label"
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
                <Spinner v-if="processing" />
                Reset password
            </Button>
        </div>
    </Form>
</template>
