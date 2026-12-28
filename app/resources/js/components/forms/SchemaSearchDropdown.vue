<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from 'reka-ui';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import DynamicIcon from '@/components/DynamicIcon.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import { __ } from '@/composables/useTranslation';
import type {
    MultiSelectValue,
    MultiSelectOption,
} from './useSchemaMultiSelect';

import { schemaPickerTriggerClass } from './schemaPickerStyles';

const props = defineProps<{
    id: string;
    options: MultiSelectOption[];
    fallback: string | null;
    disabled?: boolean;
    error?: string;
    placeholder?: string | null;
    single?: boolean;
    selectedOption?: MultiSelectOption;
}>();
const search = defineModel<string>('search', { required: true });
const emit = defineEmits<{ choose: [value: MultiSelectValue] }>();
const open = ref(false);
watch(open, (value) => {
    if (!value) search.value = '';
});
function choose(option: MultiSelectOption) {
    if (props.disabled || option.disabled) return;
    emit('choose', option.value);
    if (props.single) open.value = false;
}
function chooseFirst() {
    if (!props.single) return;
    const option = props.options.find((option) => !option.disabled);
    if (option) choose(option);
}
</script>

<template>
    <PopoverRoot v-model:open="open">
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                variant="outline"
                :disabled="disabled"
                :class="schemaPickerTriggerClass"
                :aria-invalid="!!error"
                :aria-describedby="error ? id + '-error' : undefined"
            >
                <span class="flex min-w-0 items-center gap-2">
                    <WorkspaceAvatar
                        v-if="fallback"
                        :image="selectedOption?.image"
                        :icon="selectedOption?.icon"
                        :flag="selectedOption?.flag"
                        :color="selectedOption?.color"
                        :foreground-color="selectedOption?.foregroundColor"
                        :fallback="fallback"
                        size="small"
                        cover
                    />
                    <span
                        class="truncate"
                        :class="
                            selectedOption
                                ? 'text-foreground'
                                : 'text-muted-foreground'
                        "
                        >{{
                            selectedOption?.label ??
                            (placeholder || __('common_ui.choose'))
                        }}</span
                    >
                </span>
                <DynamicIcon
                    name="chevron-down"
                    class="size-4 text-muted-foreground opacity-50"
                />
            </Button>
        </PopoverTrigger>
        <PopoverPortal>
            <PopoverContent
                align="start"
                :side-offset="4"
                class="theme-workspace z-[100] w-[var(--reka-popover-trigger-width)] max-w-[calc(100vw-2rem)] rounded-lg border border-border bg-card p-2 shadow-lg"
            >
                <Input
                    v-model="search"
                    :placeholder="__('common_ui.search')"
                    :aria-label="__('common_ui.search')"
                    :disabled="disabled"
                    class="mb-2"
                    @keydown.enter.prevent="chooseFirst"
                />
                <div class="max-h-52 space-y-1 overflow-y-auto">
                    <button
                        v-for="option in options"
                        :key="option.value"
                        type="button"
                        :disabled="disabled || option.disabled"
                        :aria-pressed="single ? option.selected : undefined"
                        class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-2 text-left text-sm hover:bg-muted disabled:opacity-50 aria-pressed:bg-brand-tint/15 aria-pressed:text-brand"
                        @click="choose(option)"
                    >
                        <span class="flex min-w-0 flex-1 items-center gap-2">
                            <WorkspaceAvatar
                                v-if="fallback"
                                :image="option.image"
                                :icon="option.icon"
                                :flag="option.flag"
                                :color="option.color"
                                :foreground-color="option.foregroundColor"
                                :fallback="fallback"
                                size="small"
                                cover
                            />
                            <span class="min-w-0 wrap-anywhere">{{
                                option.label
                            }}</span>
                        </span>
                        <DynamicIcon
                            v-if="single && option.selected"
                            name="check"
                            class="size-4 shrink-0"
                        />
                    </button>
                    <p
                        v-if="!options.length"
                        class="px-2 py-3 text-sm text-muted-foreground"
                    >
                        {{ __('custom_attribute.no_choices') }}
                    </p>
                </div>
            </PopoverContent>
        </PopoverPortal>
    </PopoverRoot>
</template>
