<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'auth_ui.forgot',
        description: 'auth_ui.forgot_description',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="__('auth_ui.forgot')" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <div class="space-y-6">
        <Form v-bind="email.form()" v-slot="{ errors, processing }">
            <InputField
                :label="__('profile.email')"
                :error="errors.email"
                id="email"
                type="email"
                name="email"
                autocomplete="off"
                autofocus
                placeholder="email@example.com"
            />

            <div class="my-6 flex items-center justify-start">
                <Button
                    class="w-full"
                    :disabled="processing"
                    data-test="email-password-reset-link-button"
                >
                    <Spinner v-if="processing" />{{
                        __('auth_ui.email_reset_link')
                    }}</Button
                >
            </div>
        </Form>

        <div class="space-x-1 text-center text-sm text-muted-foreground">
            <span>{{ __('auth_ui.return_to') }}</span>
            <TextLink :href="login()">{{ __('auth_ui.login') }}</TextLink>
        </div>
    </div>
</template>
