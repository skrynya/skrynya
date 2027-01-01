<script setup lang="ts">
import FormDialog from '@/components/forms/FormDialog.vue';
import { __ } from '@/composables/useTranslation';
import DirectoryBulkField from './DirectoryBulkField.vue';
import { type BulkOperations } from './bulkOperations';
import { useDirectoryBulkDialog } from './useDirectoryBulkDialog';

const props = defineProps<{
    config: BulkOperations;
    ids: number[];
    removing: boolean;
}>();
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ success: [] }>();
const { fields, changes, errors, busy, tagsMode, valid, toggle, submit } =
    useDirectoryBulkDialog(props, open, () => emit('success'));
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="
            __(removing ? 'bulk_operations.delete' : 'bulk_operations.edit')
        "
        :description="
            __(
                removing
                    ? 'bulk_operations.delete_description'
                    : 'bulk_operations.edit_description',
                { count: ids.length },
            )
        "
        :icon="removing ? 'trash-2' : 'pencil'"
        :destructive="removing"
        :busy="busy"
        :submit-disabled="!ids.length || (!removing && !valid)"
        :cancel-label="__('access.cancel')"
        :submit-label="__(removing ? 'bulk_operations.delete' : 'access.save')"
        @submit="submit"
    >
        <template v-if="!removing">
            <DirectoryBulkField
                v-for="field in fields"
                :key="field.key"
                v-model:tags-mode="tagsMode"
                :field="field"
                :changes="changes"
                :busy="busy"
                @toggle="toggle(field)"
                @update="changes[field.key] = $event"
            />
        </template>
        <p
            v-for="(error, key) in errors"
            :key="key"
            role="alert"
            class="text-sm text-error-text"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
