<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/PasskeyVerify.vue';

defineOptions({
    layout: {
        title: 'auth_ui.login_title',
        description: 'auth_ui.login_description',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();
</script>

<template>
    <Head :title="__('auth_ui.login')" />

    <div
        v-if="status"
        class="mb-4 text-center text-sm font-medium text-green-600"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <InputField
                :label="__('profile.email')"
                :error="errors.email"
                id="email"
                type="email"
                name="email"
                required
                autofocus
                :tabindex="1"
                autocomplete="email"
                inputmode="email"
                autocapitalize="none"
                autocorrect="off"
                :spellcheck="false"
                placeholder="email@example.com"
            />

            <InputField
                :label="__('profile.password')"
                type="password"
                :error="errors.password"
                id="password"
                name="password"
                required
                :tabindex="2"
                autocomplete="current-password"
                :placeholder="__('profile.password')"
            >
                <template #label-action>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                        :tabindex="5"
                        >{{ __('auth_ui.forgot_question') }}</TextLink
                    >
                </template>
            </InputField>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" :tabindex="3" />
                    <span>{{ __('auth_ui.remember') }}</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />{{ __('auth_ui.login') }}</Button
            >
        </div>

        <div class="text-center text-sm text-muted-foreground">
            {{ __('auth_ui.no_account')
            }}<TextLink :href="register()" :tabindex="5">{{
                __('auth_ui.sign_up')
            }}</TextLink>
        </div>
    </Form>
</template>
