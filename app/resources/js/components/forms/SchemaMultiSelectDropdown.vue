<script setup lang="ts">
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

defineProps<{
    id: string;
    options: MultiSelectOption[];
    fallback: string | null;
    disabled?: boolean;
}>();
const search = defineModel<string>('search', { required: true });
defineEmits<{ toggle: [value: MultiSelectValue] }>();
</script>

<template>
    <PopoverRoot>
        <PopoverTrigger as-child>
            <Button
                :id="id"
                type="button"
                variant="outline"
                :disabled="disabled"
                class="w-full justify-between"
            >
                <span class="flex min-w-0 items-center gap-2">
                    <WorkspaceAvatar
                        v-if="fallback"
                        :fallback="fallback"
                        size="small"
                    />
                    <span class="truncate">{{ __('common_ui.choose') }}</span>
                </span>
                <DynamicIcon
                    name="chevrons-up-down"
                    class="size-4 text-muted-foreground"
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
                    :placeholder="__('location.search')"
                    :disabled="disabled"
                    class="mb-2"
                />
                <div class="max-h-52 space-y-1 overflow-y-auto">
                    <button
                        v-for="option in options"
                        :key="option.value"
                        type="button"
                        :disabled="disabled || option.disabled"
                        :aria-pressed="option.selected"
                        class="flex w-full items-center justify-between gap-2 rounded-md px-2 py-2 text-left text-sm hover:bg-muted aria-pressed:bg-brand-tint/15 aria-pressed:text-brand"
                        @click="$emit('toggle', option.value)"
                    >
                        <span class="flex min-w-0 flex-1 items-center gap-2">
                            <WorkspaceAvatar
                                v-if="fallback"
                                :image="option.image"
                                :icon="option.icon"
                                :fallback="fallback"
                                size="small"
                                cover
                            />
                            <span class="min-w-0 wrap-anywhere">{{
                                option.label
                            }}</span>
                        </span>
                        <DynamicIcon
                            v-if="option.selected"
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
