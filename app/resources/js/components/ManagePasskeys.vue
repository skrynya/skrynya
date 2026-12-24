<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { router } from '@inertiajs/vue3';

import type { Passkey } from '@/types/auth';
import Heading from '@/components/Heading.vue';
import PasskeyItem from '@/components/PasskeyItem.vue';
import PasskeyRegister from '@/components/PasskeyRegister.vue';
import type { DeleteConfirmation } from '@/types/delete-confirmation';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
    passkeyDeleteDialog?: DeleteConfirmation | null;
};

withDefaults(defineProps<Props>(), {
    canManagePasskeys: false,
    passkeys: () => [],
    passkeyDeleteDialog: null,
});

const handleRegisterSuccess = () => {
    router.reload();
};
</script>

<template>
    <div v-if="canManagePasskeys" class="space-y-6">
        <Heading
            variant="small"
            :title="__('security.passkeys_title')"
            :description="__('security.passkeys_description')"
        />

        <div class="overflow-hidden rounded-lg border border-border">
            <template v-if="passkeys.length">
                <PasskeyItem
                    v-for="passkey in passkeys"
                    :key="passkey.id"
                    :passkey="passkey"
                    :delete-dialog="passkeyDeleteDialog"
                />
            </template>

            <div v-else class="p-8 text-center">
                <div
                    class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-muted"
                >
                    <DynamicIcon
                        name="key-round"
                        class="h-7 w-7 text-muted-foreground"
                    />
                </div>
                <p class="font-medium">
                    {{ __('security.no_passkeys_title') }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ __('security.no_passkeys_description') }}
                </p>
            </div>
        </div>

        <PasskeyRegister @success="handleRegisterSuccess" />
    </div>
</template>
