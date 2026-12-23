<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import { computed, nextTick, ref, watch } from 'vue';
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from 'reka-ui';
import CountryFlag from '@/components/CountryFlag.vue';

import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { Input } from '@/components/ui/input';

import type { ChoiceCopy, PresetOption } from './types';

const props = defineProps<{
    title: string;
    icon: string;
    flags?: boolean;
    lockedValues?: readonly string[];
    options: PresetOption[];
    copy: ChoiceCopy;
}>();

const selected = defineModel<string[]>({ required: true });
const open = ref(false);
const dropdownOpen = ref(false);
const query = ref('');
const searchContainer = ref<HTMLElement>();
const trigger = ref<HTMLButtonElement>();
const selectedSet = computed(() => new Set(selected.value));
const lockedSet = computed(() => new Set(props.lockedValues ?? []));
const available = computed(() =>
    props.options.filter((option) => !selectedSet.value.has(option.value)),
);
const selectedOptions = computed(() =>
    props.options.filter((option) => selectedSet.value.has(option.value)),
);
const canClear = computed(() =>
    selected.value.some((value) => !lockedSet.value.has(value)),
);
watch(dropdownOpen, (value) => {
    if (!value) query.value = '';
});
const filtered = computed(() => {
    const term = query.value.trim().toLowerCase();
    return [...available.value]
        .sort((a, b) => a.label.localeCompare(b.label))
        .filter(
            (option) =>
                !term ||
                option.label.toLowerCase().includes(term) ||
                option.value.toLowerCase().includes(term),
        );
});
async function choose(value: string) {
    if (
        selectedSet.value.has(value) ||
        !available.value.some((option) => option.value === value)
    )
        return;
    selected.value = [...selected.value, value];
    query.value = '';
    await nextTick();
    searchContainer.value?.querySelector('input')?.focus();
}

async function remove(value: string) {
    if (lockedSet.value.has(value)) return;
    selected.value = selected.value.filter((item) => item !== value);
    await nextTick();
    trigger.value?.focus();
}

function clear() {
    selected.value = selected.value.filter((value) =>
        lockedSet.value.has(value),
    );
}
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
                    :name="icon"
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
                        ref="trigger"
                        type="button"
                        :aria-label="title + ': ' + copy.choose"
                        class="flex h-11 w-full min-w-0 items-center gap-2.5 rounded-lg border border-gray-200 bg-white px-3 text-sm font-medium text-gray-900 shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-sky-500 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100"
                    >
                        <span
                            class="flex size-6 shrink-0 items-center justify-center rounded-md border border-gray-200 bg-gray-50 text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400"
                            ><DynamicIcon :name="icon" class="size-3.5"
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
                        <div ref="searchContainer" class="relative">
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
                            <button
                                v-for="option in filtered"
                                :key="option.value"
                                type="button"
                                class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 text-left text-sm font-medium hover:bg-gray-50 focus-visible:bg-sky-50 focus-visible:outline-none dark:hover:bg-gray-800/60 dark:focus-visible:bg-sky-950/60"
                                @click="choose(option.value)"
                            >
                                <CountryFlag
                                    v-if="flags"
                                    :code="option.value"
                                /><DynamicIcon
                                    :name="option.icon || icon"
                                    :fallback="icon"
                                    :style="
                                        option.color
                                            ? { color: option.color }
                                            : undefined
                                    "
                                    v-else
                                    class="size-4 text-gray-400"
                                /><span class="min-w-0 flex-1">{{
                                    option.label
                                }}</span>
                                <span
                                    v-if="option.label !== option.value"
                                    class="text-xs text-muted-foreground"
                                    >{{ option.value }}</span
                                >
                            </button>
                            <p
                                v-if="!filtered.length"
                                class="py-3 text-center text-sm text-muted-foreground"
                            >
                                {{
                                    available.length
                                        ? copy.empty
                                        : copy.all_selected
                                }}
                            </p>
                        </div>
                    </PopoverContent>
                </PopoverPortal>
            </PopoverRoot>
            <ul
                v-if="selectedOptions.length"
                class="flex max-h-48 flex-wrap gap-1.5 overflow-y-auto p-0.5"
            >
                <li
                    v-for="option in selectedOptions"
                    :key="option.value"
                    class="inline-flex max-w-full items-center gap-1.5 rounded-md border border-sky-200 bg-sky-50 px-2 py-1 text-xs font-medium text-sky-800 dark:border-sky-800 dark:bg-sky-950/60 dark:text-sky-200"
                >
                    <CountryFlag v-if="flags" :code="option.value" />
                    <DynamicIcon
                        v-else
                        :name="option.icon || icon"
                        :fallback="icon"
                        :style="
                            option.color ? { color: option.color } : undefined
                        "
                        class="size-3.5 shrink-0"
                    />
                    <span class="min-w-0 break-words">{{ option.label }}</span>
                    <button
                        type="button"
                        class="grid size-5 shrink-0 place-items-center rounded-sm hover:bg-sky-200 focus-visible:ring-2 focus-visible:ring-sky-500 disabled:cursor-not-allowed disabled:opacity-50 dark:hover:bg-sky-800"
                        :disabled="lockedSet.has(option.value)"
                        :aria-label="copy.remove.replace(':name', option.label)"
                        :title="
                            lockedSet.has(option.value)
                                ? copy.required
                                : copy.remove.replace(':name', option.label)
                        "
                        @click="remove(option.value)"
                    >
                        <DynamicIcon name="x" class="size-3.5" />
                    </button>
                </li>
            </ul>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    size="sm"
                    variant="outline"
                    :disabled="!available.length"
                    @click="selected = options.map((option) => option.value)"
                    >{{ copy.select_all }}</Button
                >
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    :disabled="!canClear"
                    @click="clear"
                    >{{ copy.clear }}</Button
                >
            </div>
        </CollapsibleContent>
    </Collapsible>
</template>
