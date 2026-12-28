<script setup lang="ts">
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import { __ } from '@/composables/useTranslation';
import { deleteMethod as deleteBackup } from '@/routes/backups';
import type { BackupArchive } from '@/types/backups';
const props = defineProps<{ selected: BackupArchive | null }>();
const open = defineModel<boolean>('open', { required: true });
const deletion = useForm({});
watch(open, () => deletion.clearErrors());
function confirmDelete() {
    if (!open.value || !props.selected || deletion.processing) return;
    deletion.delete(deleteBackup.url(props.selected.name), {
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
        :title="__('backup.delete')"
        :description="selected?.name ?? ''"
        icon="trash-2"
        :cancel-label="__('backup.cancel')"
        :submit-label="__('backup.delete')"
        :busy="deletion.processing"
        destructive
        @submit="confirmDelete"
    >
        <p>{{ __('backup.delete_confirm') }}</p>
        <p
            v-for="(error, key) in deletion.errors"
            :key="key"
            class="text-sm text-destructive"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
