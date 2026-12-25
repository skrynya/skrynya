<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import { Form, Head, usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

defineProps<{ deleteDialog: DeleteConfirmation | null }>();

const fields = [
    {
        name: 'name',
        label: 'profile.name',
        type: 'text',
        autocomplete: 'name',
        placeholder: 'profile.name_placeholder',
    },
    {
        name: 'email',
        label: 'profile.email',
        type: 'email',
        autocomplete: 'username',
        placeholder: 'profile.email_placeholder',
    },
] as const;

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head :title="__('profile.profile_settings')" />

    <h1 class="sr-only">{{ __('profile.profile_settings') }}</h1>

    <div class="flex flex-col gap-10">
        <section class="flex flex-col gap-6">
            <Heading
                variant="small"
                :title="__('profile.title')"
                :description="__('profile.description')"
            />

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-6"
                v-slot="{ errors, processing }"
            >
                <InputField
                    v-for="field in fields"
                    :key="field.name"
                    v-bind="field"
                    :label="__(field.label)"
                    :placeholder="__(field.placeholder)"
                    :id="field.name"
                    :error="errors[field.name]"
                    :default-value="user[field.name]"
                    error-class="mt-2"
                    class="mt-1 block w-full"
                    required
                />

                <div
                    v-if="page.props.mustVerifyEmail && !user.email_verified_at"
                >
                    <p class="-mt-4 text-sm text-muted-foreground">
                        {{ __('profile.email_unverified') }}
                        <Link
                            :href="send()"
                            as="button"
                            class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                        >
                            {{ __('profile.resend_verification') }}
                        </Link>
                    </p>

                    <div
                        v-if="page.props.status === 'verification-link-sent'"
                        class="mt-2 text-sm font-medium text-success-text"
                    >
                        {{ __('profile.verification_sent') }}
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="processing"
                        data-test="update-profile-button"
                        >{{ __('profile.save') }}</Button
                    >
                </div>
            </Form>
        </section>
        <section v-if="deleteDialog" class="border-t border-border pt-8">
            <DeleteUser :definition="deleteDialog" :name="user.name" />
        </section>
    </div>
</template>
