<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import type { Passkey } from '@/types/auth';
import type { DeleteConfirmation } from '@/types/delete-confirmation';

defineProps<{ passkey: Passkey; deleteDialog: DeleteConfirmation | null }>();
const open = ref(false);
</script>

<template>
    <div class="flex items-center justify-between border-b p-4 last:border-b-0">
        <div class="flex items-center gap-4">
            <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-muted"
            >
                <DynamicIcon
                    name="key-round"
                    class="h-5 w-5 text-muted-foreground"
                />
            </div>
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <p class="font-medium tracking-tight">{{ passkey.name }}</p>
                    <span
                        v-if="passkey.authenticator"
                        class="inline-flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium tracking-wide text-muted-foreground uppercase ring-1 ring-border ring-inset"
                    >
                        {{ passkey.authenticator }}
                    </span>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{
                        __('security.added', { time: passkey.created_at_diff })
                    }}
                    <template v-if="passkey.last_used_at_diff">
                        <span class="mx-1 text-muted-foreground/50">/</span>
                        {{
                            __('security.last_used', {
                                time: passkey.last_used_at_diff,
                            })
                        }}
                    </template>
                </p>
            </div>
        </div>

        <template v-if="deleteDialog">
            <Button
                type="button"
                variant="ghost-destructive"
                size="sm"
                :aria-label="__('security.remove') + ': ' + passkey.name"
                @click="open = true"
            >
                <DynamicIcon name="trash-2" class="size-4" />
            </Button>
            <DeleteConfirmationDialog
                v-model:open="open"
                :definition="deleteDialog"
                :name="passkey.name"
                :url="destroy.url(passkey.id)"
                :wide="false"
            />
        </template>
    </div>
</template>
