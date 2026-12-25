<script setup lang="ts">
import { computed } from 'vue';
import FormField from './FormField.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { SchemaField, SchemaValue } from '@/types/form-schema';
import { useSchemaOptionAvatars } from './useSchemaOptionAvatars';

const props = defineProps<{
    id: string;
    field: SchemaField;
    error?: string;
    disabled?: boolean;
}>();
const value = defineModel<SchemaValue>({ required: true });
const { configuration, fallback, avatar } = useSchemaOptionAvatars(
    () => props.field,
);
const selected = computed(() =>
    props.field.options.find(
        (option) => String(option.value) === String(value.value ?? ''),
    ),
);
</script>

<template>
    <FormField :id="id" :label="field.label" :error="error">
        <template
            v-if="
                configuration.allowClear === true &&
                value != null &&
                value !== ''
            "
            #label-action
        >
            <Button
                type="button"
                variant="ghost"
                size="sm"
                :disabled="disabled"
                @click="value = null"
                >{{ __('custom_attribute.clear') }}</Button
            >
        </template>
        <Select
            :model-value="String(value ?? '')"
            :disabled="disabled"
            @update:model-value="value = String($event)"
        >
            <SelectTrigger
                :id="id"
                class="w-full"
                :class="fallback ? 'data-[size=default]:h-12' : ''"
                :aria-invalid="!!error"
                :aria-describedby="error ? id + '-error' : undefined"
            >
                <SelectValue v-if="fallback && selected">
                    <span class="flex min-w-0 items-center gap-2">
                        <WorkspaceAvatar
                            :image="avatar(selected.value)?.image"
                            :icon="avatar(selected.value)?.icon"
                            :fallback="fallback"
                            cover
                        />
                        <span class="truncate">{{ selected.label }}</span>
                    </span>
                </SelectValue>
                <SelectValue
                    v-else
                    :placeholder="field.placeholder ?? undefined"
                />
            </SelectTrigger>
            <SelectContent>
                <SelectItem
                    v-for="option in field.options"
                    :key="option.value"
                    :value="String(option.value)"
                    :disabled="option.disabled"
                >
                    <WorkspaceAvatar
                        v-if="fallback"
                        :image="avatar(option.value)?.image"
                        :icon="avatar(option.value)?.icon"
                        :fallback="fallback"
                        cover
                    />
                    <span class="truncate">{{ option.label }}</span>
                </SelectItem>
            </SelectContent>
        </Select>
    </FormField>
</template>
