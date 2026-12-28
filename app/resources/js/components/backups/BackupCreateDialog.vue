<script setup lang="ts">
import { computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import { Input } from '@/components/ui/input';
import { __ } from '@/composables/useTranslation';
import { create as createBackup } from '@/routes/backups';
import { backupKeyHint } from './backupPresentation';
const props = defineProps<{ hasEncryptionKey: boolean }>();
const open = defineModel<boolean>('open', { required: true });
const creation = useForm({
    name: '',
    note: '',
    include_media: true,
    encryption_key: '',
});
const keyHint = computed(() => backupKeyHint(props.hasEncryptionKey));
watch(open, (value) => {
    if (!value) {
        creation.reset();
        creation.clearErrors();
    }
});
function create() {
    if (
        !open.value ||
        creation.processing ||
        (!props.hasEncryptionKey && creation.encryption_key.length < 12)
    )
        return;
    creation
        .transform((data) => ({
            ...data,
            encryption_key: data.encryption_key || null,
        }))
        .post(createBackup.url(), {
            preserveScroll: true,
            onSuccess: () => {
                open.value = false;
            },
        });
}
</script>

<template>
    <FormDialog
        v-model:open="open"
        :title="__('backup.create')"
        :description="__('backup.description')"
        icon="database-backup"
        :cancel-label="__('backup.cancel')"
        :submit-label="__('backup.create')"
        :busy="creation.processing"
        :submit-disabled="
            !hasEncryptionKey && creation.encryption_key.length < 12
        "
        @submit="create"
    >
        <label class="grid gap-2 text-sm"
            >{{ __('backup.name')
            }}<Input v-model="creation.name" maxlength="80"
        /></label>
        <label class="grid gap-2 text-sm"
            >{{ __('backup.note')
            }}<textarea
                v-model="creation.note"
                maxlength="1000"
                class="min-h-20 rounded-md border border-input bg-background p-2"
            />
        </label>
        <label class="flex items-center gap-2 text-sm"
            ><input
                v-model="creation.include_media"
                type="checkbox"
                class="size-4 accent-primary"
            />{{ __('backup.include_media') }}</label
        >
        <label class="grid gap-2 text-sm"
            >{{ __('backup.key')
            }}<Input
                v-model="creation.encryption_key"
                type="password"
                autocomplete="new-password"
            /><span class="text-xs text-muted-foreground">{{
                keyHint
            }}</span></label
        >
        <p
            v-for="(error, key) in creation.errors"
            :key="key"
            class="text-sm text-destructive"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
