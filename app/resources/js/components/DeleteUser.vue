<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import { ref } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import type { DeleteConfirmation } from '@/types/delete-confirmation';

defineProps<{ definition: DeleteConfirmation; name: string }>();
const open = ref(false);
</script>

<template>
    <div class="space-y-6">
        <Heading
            variant="small"
            :title="__('profile.delete_account')"
            :description="__('profile.delete_account_description')"
        />
        <div
            class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
        >
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">
                    {{ __('profile.delete_warning_title') }}
                </p>
                <p class="text-sm">{{ __('profile.delete_warning_text') }}</p>
            </div>
            <Button
                type="button"
                variant="destructive"
                data-test="delete-user-button"
                @click="open = true"
            >
                {{ __('profile.delete_account') }}
            </Button>
            <DeleteConfirmationDialog
                v-model:open="open"
                :definition="definition"
                :name="name"
                :url="ProfileController.destroy.url()"
                :wide="false"
                submit-test-id="confirm-delete-user-button"
            />
        </div>
    </div>
</template>
