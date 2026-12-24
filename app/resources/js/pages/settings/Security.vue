<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head } from '@inertiajs/vue3';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { edit } from '@/routes/security';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';

// oxfmt-ignore
type Props = {
    passwordRules: string;
} & ManagePasskeysProps &
    ManageTwoFactorProps;

const props = defineProps<Props>();

const passwordFields = [
    {
        name: 'current_password',
        label: 'security.current_password',
        autocomplete: 'current-password',
    },
    {
        name: 'password',
        label: 'security.new_password',
        autocomplete: 'new-password',
    },
    {
        name: 'password_confirmation',
        label: 'security.confirm_password',
        autocomplete: 'new-password',
    },
] as const;

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Security settings',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head :title="__('security.title')" />

    <h1 class="sr-only">{{ __('security.title') }}</h1>

    <div class="flex flex-col gap-10">
        <section class="space-y-6">
            <Heading
                variant="small"
                :title="__('security.update_password')"
                :description="__('security.update_password_description')"
            />

            <Form
                v-bind="SecurityController.update.form()"
                :options="{
                    preserveScroll: true,
                }"
                reset-on-success
                :reset-on-error="[
                    'password',
                    'password_confirmation',
                    'current_password',
                ]"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <InputField
                    v-for="field in passwordFields"
                    :key="field.name"
                    v-bind="field"
                    :label="__(field.label)"
                    :id="field.name"
                    :error="errors[field.name]"
                    :placeholder="__(field.label)"
                    :passwordrules="
                        field.name === 'current_password'
                            ? undefined
                            : props.passwordRules
                    "
                    type="password"
                    class="mt-1 block w-full"
                />

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="processing"
                        data-test="update-password-button"
                    >
                        {{ __('security.save_password') }}
                    </Button>
                </div>
            </Form>
        </section>

        <ManageTwoFactor
            class="border-t border-border pt-8"
            :canManageTwoFactor="canManageTwoFactor"
            :requiresConfirmation="requiresConfirmation"
            :twoFactorEnabled="twoFactorEnabled"
        />

        <ManagePasskeys
            class="border-t border-border pt-8"
            :canManagePasskeys="canManagePasskeys"
            :passkeys="passkeys"
            :passkey-delete-dialog="passkeyDeleteDialog"
        />
    </div>
</template>
