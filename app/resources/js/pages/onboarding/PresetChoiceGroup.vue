<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { computed, ref, watch } from 'vue';
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from 'reka-ui';
import CountryFlag from '@/components/CountryFlag.vue';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';

import type { ChoiceCopy, PresetOption } from './types';

const props = defineProps<{
    title: string;
    icon: 'flag' | 'coins';
    options: PresetOption[];
    copy: ChoiceCopy;
}>();

const selected = defineModel<string[]>({ required: true });
const open = ref(false);
const dropdownOpen = ref(false);
const query = ref('');
watch(dropdownOpen, (value) => {
    if (!value) query.value = '';
});
const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();
    return [...props.options]
        .sort((a, b) => a.label.localeCompare(b.label))
        .filter(
            (option) =>
                !term ||
                option.label.toLowerCase().includes(term) ||
                option.value.toLowerCase().includes(term),
        );
});
const toggle = (value: string, checked: boolean | 'indeterminate') => {
    selected.value =
        checked === true
            ? [...new Set([...selected.value, value])]
            : selected.value.filter((item) => item !== value);
};
</script>

<template>
    <Collapsible
        v-model:open="open"
        class="rounded-xl border border-gray-200 dark:border-gray-700/60"
    >
        <CollapsibleTrigger as-child>
            <button
                type="button"
                class="flex w-full items-center gap-2.5 px-3 py-3 text-left text-sm font-semibold"
            >
                <DynamicIcon
                    name="flag"
                    v-if="icon === 'flag'"
                    class="size-4 text-muted-foreground"
                />
                <DynamicIcon
                    name="coins"
                    v-else
                    class="size-4 text-muted-foreground"
                />
                <span class="flex-1">{{ title }}</span>
                <span
                    class="rounded-full border border-sky-200/60 bg-sky-100 px-2 py-0.5 text-xs font-medium text-sky-700 dark:border-sky-800/60 dark:bg-sky-950/60 dark:text-sky-300"
                    >{{ selected.length }} / {{ options.length }}</span
                >
                <DynamicIcon
                    name="chevron-down"
                    class="size-4 text-muted-foreground transition-transform"
                    :class="open ? 'rotate-180' : ''"
                />
            </button>
        </CollapsibleTrigger>
        <CollapsibleContent class="space-y-3 border-t border-border p-3">
            <PopoverRoot v-model:open="dropdownOpen">
                <PopoverTrigger as-child>
                    <button
                        type="button"
                        :aria-label="title + ': ' + copy.choose"
                        class="flex h-11 w-full min-w-0 items-center gap-2.5 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-900 shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-md border border-gray-200 bg-gray-50 text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                            ><DynamicIcon
                                name="flag"
                                v-if="icon === 'flag'"
                                class="size-3.5" /><DynamicIcon
                                name="coins"
                                v-else
                                class="size-3.5"
                        /></span>
                        <span
                            class="min-w-0 flex-1 truncate text-left text-gray-600 dark:text-gray-300"
                            >{{ copy.choose }}</span
                        >
                        <DynamicIcon
                            name="chevron-down"
                            class="size-4 text-gray-400"
                        />
                    </button>
                </PopoverTrigger>
                <PopoverPortal>
                    <PopoverContent
                        align="start"
                        :side-offset="4"
                        class="z-50 w-[var(--reka-popover-trigger-width)] max-w-[calc(100vw-16px)] space-y-2 rounded-xl border border-gray-200 bg-white p-2 shadow-xl dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <div class="relative">
                            <DynamicIcon
                                name="search"
                                class="pointer-events-none absolute top-2.5 left-2.5 size-4 text-muted-foreground"
                            />
                            <Input
                                v-model="query"
                                class="pl-8"
                                :aria-label="copy.search + ': ' + title"
                                :placeholder="copy.search_placeholder"
                            />
                        </div>
                        <div class="max-h-52 space-y-1 overflow-y-auto pr-1">
                            <label
                                v-for="option in filtered"
                                :key="option.value"
                                :class="
                                    selected.includes(option.value)
                                        ? 'bg-sky-50 text-sky-900 dark:bg-sky-950/60 dark:text-sky-200'
                                        : 'hover:bg-gray-50 dark:hover:bg-gray-800/60'
                                "
                                class="flex cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium"
                            >
                                <Checkbox
                                    :model-value="
                                        selected.includes(option.value)
                                    "
                                    @update:model-value="
                                        toggle(option.value, $event)
                                    "
                                />
                                <CountryFlag
                                    v-if="icon === 'flag'"
                                    :code="option.value"
                                /><DynamicIcon
                                    name="coins"
                                    v-else
                                    class="size-4 text-gray-400"
                                /><span class="min-w-0 flex-1">{{
                                    option.label
                                }}</span>
                                <span class="text-xs text-muted-foreground">{{
                                    option.value
                                }}</span>
                            </label>
                            <p
                                v-if="!filtered.length"
                                class="py-3 text-center text-sm text-muted-foreground"
                            >
                                {{ copy.empty }}
                            </p>
                        </div>
                    </PopoverContent>
                </PopoverPortal>
            </PopoverRoot>
            <div v-if="selected.length" class="flex flex-wrap gap-1.5">
                <span
                    v-for="option in options
                        .filter((item) => selected.includes(item.value))
                        .slice(0, 4)"
                    :key="option.value"
                    class="inline-flex max-w-full items-center gap-1.5 rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-xs font-medium text-sky-800 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                >
                    <CountryFlag
                        v-if="icon === 'flag'"
                        :code="option.value"
                    />{{ option.label }}
                </span>
                <span
                    v-if="selected.length > 4"
                    class="rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                    >+{{ selected.length - 4 }}</span
                >
            </div>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    @click="selected = options.map((option) => option.value)"
                    >{{ copy.select_all }}</Button
                >
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click="selected = []"
                    >{{ copy.clear }}</Button
                >
            </div>
        </CollapsibleContent>
    </Collapsible>
</template>
