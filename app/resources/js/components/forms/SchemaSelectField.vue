<script setup lang="ts">
import { computed, ref } from 'vue';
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
import {
    schemaOptionMatches,
    useSchemaOptionAvatars,
} from './useSchemaOptionAvatars';
import { schemaPickerTriggerClass } from './schemaPickerStyles';
import SchemaSearchDropdown from './SchemaSearchDropdown.vue';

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
const search = ref('');
const options = computed(() =>
    props.field.options.map((option) => ({
        ...option,
        selected: String(option.value) === String(value.value ?? ''),
        icon: avatar(option.value)?.icon,
        image: avatar(option.value)?.image,
        flag: avatar(option.value)?.flag,
        color: avatar(option.value)?.color,
        foregroundColor: avatar(option.value)?.foregroundColor,
    })),
);
const selected = computed(() =>
    options.value.find((option) => option.selected),
);
const choices = computed(() =>
    options.value.filter(
        (option) =>
            (!configuration.value.optionAvailability || !option.disabled) &&
            schemaOptionMatches(option, search.value, option.flag),
    ),
);
const pickerDisabled = computed(
    () =>
        props.disabled ||
        (configuration.value.disableEmptyOptions === true &&
            !options.value.some((option) => !option.disabled)),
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
        <SchemaSearchDropdown
            v-if="configuration.searchable === true"
            :id="id"
            v-model:search="search"
            :options="choices"
            :selected-option="selected"
            :fallback="fallback"
            :disabled="pickerDisabled"
            :error="error"
            :placeholder="field.placeholder"
            single
            @choose="value = String($event)"
        />
        <Select
            v-else
            :model-value="String(value ?? '')"
            :disabled="pickerDisabled"
            @update:model-value="value = String($event)"
        >
            <SelectTrigger
                :id="id"
                :class="schemaPickerTriggerClass"
                :aria-invalid="!!error"
                :aria-describedby="error ? id + '-error' : undefined"
            >
                <span class="flex min-w-0 flex-1 items-center gap-2">
                    <WorkspaceAvatar
                        v-if="fallback"
                        :image="selected ? avatar(selected.value)?.image : null"
                        :icon="selected ? avatar(selected.value)?.icon : null"
                        :flag="selected ? avatar(selected.value)?.flag : null"
                        :color="selected ? avatar(selected.value)?.color : null"
                        :foreground-color="
                            selected
                                ? avatar(selected.value)?.foregroundColor
                                : null
                        "
                        :fallback="fallback"
                        size="small"
                        cover
                    />
                    <SelectValue
                        class="min-w-0 overflow-hidden"
                        :placeholder="
                            field.placeholder || __('common_ui.choose')
                        "
                    >
                        <span
                            class="min-w-0 truncate"
                            :class="
                                selected
                                    ? 'text-foreground'
                                    : 'text-muted-foreground'
                            "
                            >{{
                                selected?.label ??
                                (field.placeholder || __('common_ui.choose'))
                            }}</span
                        >
                    </SelectValue>
                </span>
            </SelectTrigger>
            <SelectContent
                class="theme-workspace z-[100] rounded-lg border-border bg-card shadow-lg"
            >
                <SelectItem
                    v-for="option in field.options"
                    :key="option.value"
                    :value="String(option.value)"
                    :disabled="option.disabled"
                    class="gap-2 rounded-md py-2 data-[state=checked]:bg-brand-tint/15 data-[state=checked]:text-brand"
                >
                    <WorkspaceAvatar
                        v-if="fallback"
                        :image="avatar(option.value)?.image"
                        :icon="avatar(option.value)?.icon"
                        :flag="avatar(option.value)?.flag"
                        :color="avatar(option.value)?.color"
                        :foreground-color="
                            avatar(option.value)?.foregroundColor
                        "
                        :fallback="fallback"
                        size="small"
                        cover
                    />
                    <span class="truncate">{{ option.label }}</span>
                </SelectItem>
            </SelectContent>
        </Select>
    </FormField>
</template>
