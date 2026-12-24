<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'auth_ui.confirm_password',
        description: 'auth_ui.confirm_description',
    },
});
</script>

<template>
    <Head :title="__('auth_ui.confirm_password')" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        :label="__('auth_ui.confirm_passkey')"
        loading-:label="__('auth_ui.confirming')"
        :separator="__('auth_ui.or_password')"
    />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
    >
        <div class="space-y-6">
            <InputField
                :label="__('profile.password')"
                type="password"
                :error="errors.password"
                id="password"
                name="password"
                class="mt-1 block w-full"
                required
                autocomplete="current-password"
                autofocus
            />

            <div class="flex items-center">
                <Button
                    class="w-full"
                    :disabled="processing"
                    data-test="confirm-password-button"
                >
                    <Spinner v-if="processing" />{{
                        __('auth_ui.confirm_password')
                    }}</Button
                >
            </div>
        </div>
    </Form>
</template>
