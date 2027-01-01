<script setup lang="ts">
import SchemaFieldRenderer from '@/components/forms/SchemaFieldRenderer.vue';
import { __ } from '@/composables/useTranslation';
import type {
    SchemaField,
    SchemaValue,
    SchemaValues,
} from '@/types/form-schema';
import { bulkClearsValue, type BulkTagsMode } from './bulkOperations';

defineProps<{ field: SchemaField; changes: SchemaValues; busy: boolean }>();
const tagsMode = defineModel<BulkTagsMode>('tagsMode', { required: true });
defineEmits<{ toggle: []; update: [value: SchemaValue] }>();
</script>

<template>
    <div class="rounded-lg border border-border p-3">
        <label class="flex items-center gap-2 text-sm font-medium">
            <input
                type="checkbox"
                class="size-4 accent-brand"
                :checked="field.key in changes"
                :disabled="busy"
                @change="$emit('toggle')"
            />{{ field.label }}
        </label>
        <SchemaFieldRenderer
            v-if="field.key in changes"
            :id="'bulk-' + field.key"
            class="mt-3"
            :field="field"
            :model-value="changes[field.key] ?? null"
            :form-values="changes"
            :disabled="busy"
            @update:model-value="$emit('update', $event)"
        />
        <div
            v-if="field.key === 'tag_ids' && field.key in changes"
            class="mt-3 flex flex-wrap gap-3 text-sm"
        >
            <label class="flex items-center gap-2"
                ><input
                    v-model="tagsMode"
                    type="radio"
                    value="append"
                    :disabled="busy"
                    class="accent-brand"
                />{{ __('bulk_operations.tags_append') }}</label
            >
            <label class="flex items-center gap-2"
                ><input
                    v-model="tagsMode"
                    type="radio"
                    value="replace"
                    :disabled="busy"
                    class="accent-brand"
                />{{ __('bulk_operations.tags_replace') }}</label
            >
        </div>
        <p
            v-if="bulkClearsValue(field, changes, tagsMode)"
            class="mt-2 text-xs text-muted-foreground"
        >
            {{ __('bulk_operations.clear_value') }}
        </p>
    </div>
</template>
