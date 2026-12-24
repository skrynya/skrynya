<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        title: 'auth_ui.verify_email',
        description: 'auth_ui.verify_description',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head :title="__('auth_ui.verify_email')" />

    <div
        v-if="status === 'verification-link-sent'"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ __('auth_ui.verify_sent') }}
    </div>

    <Form
        v-bind="send.form()"
        class="space-y-6 text-center"
        v-slot="{ processing }"
    >
        <Button :disabled="processing" variant="secondary">
            <Spinner v-if="processing" />{{ __('auth_ui.resend') }}</Button
        >

        <TextLink :href="logout()" as="button" class="mx-auto block text-sm">{{
            __('profile.log_out')
        }}</TextLink>
    </Form>
</template>
