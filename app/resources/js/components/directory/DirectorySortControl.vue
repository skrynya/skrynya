<script setup lang="ts">
import { computed } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { directorySortIcon } from './directorySortIcons';
import type { DirectorySortOption } from '@/types/ui';

const props = defineProps<{
    modelValue: string;
    options: DirectorySortOption[];
    label: string;
}>();
const emit = defineEmits<{ 'update:modelValue': [value: string] }>();
const current = computed(() =>
    props.options.find(({ value }) => value === props.modelValue),
);
const title = computed(() =>
    current.value ? `${props.label}: ${current.value.label}` : props.label,
);
function change(value: unknown) {
    if (
        typeof value === 'string' &&
        props.options.some((option) => option.value === value)
    )
        emit('update:modelValue', value);
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <Button
                type="button"
                variant="outline"
                size="icon"
                class="lg:w-auto lg:px-3"
                :aria-label="title"
                :title="title"
            >
                <DynamicIcon
                    :name="directorySortIcon(current)"
                    class="size-4 shrink-0"
                />
                <span class="hidden lg:inline">{{
                    current?.label ?? label
                }}</span>
                <DynamicIcon
                    name="chevron-down"
                    class="hidden size-4 text-muted-foreground lg:block"
                />
            </Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            align="end"
            class="theme-workspace max-w-[calc(100vw-2rem)] min-w-48"
        >
            <DropdownMenuRadioGroup
                :model-value="modelValue"
                @update:model-value="change"
            >
                <DropdownMenuRadioItem
                    v-for="option in options"
                    :key="option.value"
                    :value="option.value"
                    :text-value="option.label"
                    :aria-label="option.label"
                    class="group min-h-10 cursor-pointer gap-3 pr-8 pl-3 data-[state=checked]:bg-brand-tint/10 data-[state=checked]:text-brand [&>span:first-child]:right-2 [&>span:first-child]:left-auto"
                >
                    <template #indicator-icon
                        ><DynamicIcon name="check" class="size-4 text-brand"
                    /></template>
                    <DynamicIcon
                        :name="directorySortIcon(option)"
                        class="size-4 shrink-0 text-muted-foreground group-data-[state=checked]:text-brand"
                    />
                    <span
                        class="min-w-0 flex-1 break-words whitespace-normal"
                        >{{ option.displayLabel ?? option.label }}</span
                    >
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
