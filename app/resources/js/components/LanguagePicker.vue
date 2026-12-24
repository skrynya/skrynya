<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';

import CountryFlag from '@/components/CountryFlag.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';
import { __ } from '@/composables/useTranslation';

const props = defineProps<{
    label: string;
    id?: string;
    compact?: boolean;
    disabled?: boolean;
    allowedLocales?: string[];
    invalidLocales?: string[];
}>();
const locale = defineModel<string>({ required: true });
const page = usePage();
const languages = computed(() =>
    page.props.localization.available.filter(
        (language) =>
            !props.allowedLocales ||
            props.allowedLocales.includes(language.code),
    ),
);
const selected = computed(() =>
    languages.value.find((language) => language.code === locale.value),
);

function select(value: unknown) {
    if (
        typeof value === 'string' &&
        languages.value.some((language) => language.code === value)
    ) {
        locale.value = value;
    }
}
</script>

<template>
    <DropdownMenu>
        <DropdownMenuTrigger as-child :disabled="disabled">
            <button
                :id="id"
                type="button"
                :aria-label="label"
                :title="label"
                :class="
                    cn(
                        'flex items-center gap-2 text-sm font-medium outline-none focus-visible:ring-2 focus-visible:ring-sky-500 disabled:opacity-50',
                        compact
                            ? 'rounded-full px-2.5 py-2 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700/50'
                            : 'h-11 w-full justify-between rounded-lg border border-gray-200 bg-white px-3 text-gray-900 shadow-xs dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100',
                    )
                "
            >
                <span class="flex items-center gap-2">
                    <DynamicIcon
                        name="languages"
                        v-if="compact || !selected?.flag"
                        class="size-4 text-gray-500 dark:text-gray-400"
                    />
                    <CountryFlag v-else :code="selected.flag" />
                    <span>{{ selected?.label ?? label }}</span>
                    <span
                        v-if="
                            selected && invalidLocales?.includes(selected.code)
                        "
                        class="size-2 shrink-0 rounded-full bg-destructive"
                        :title="__('common_ui.error')"
                        aria-hidden="true"
                    />
                </span>
                <DynamicIcon name="chevron-down" class="size-4 text-gray-400" />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent
            :align="compact ? 'end' : 'start'"
            class="min-w-44 rounded-lg border-gray-200 bg-white p-1 py-1.5 shadow-lg dark:border-gray-700/60 dark:bg-gray-800"
            :class="
                compact ? '' : 'w-[var(--reka-dropdown-menu-trigger-width)]'
            "
        >
            <DropdownMenuLabel
                class="px-3 pt-1.5 pb-2 text-xs font-semibold text-gray-400 uppercase dark:text-gray-500"
                >{{ label }}</DropdownMenuLabel
            >
            <DropdownMenuRadioGroup
                :model-value="locale"
                @update:model-value="select"
            >
                <DropdownMenuRadioItem
                    v-for="language in languages"
                    :key="language.code"
                    :value="language.code"
                    class="relative cursor-pointer rounded-md py-2 pr-8 pl-3 font-medium text-gray-600 focus:bg-gray-100 focus:text-gray-900 data-[state=checked]:bg-sky-50 data-[state=checked]:text-sky-700 dark:text-gray-300 dark:focus:bg-gray-700/50 dark:focus:text-gray-100 dark:data-[state=checked]:bg-sky-500/10 dark:data-[state=checked]:text-sky-300 [&>span:first-child]:right-2 [&>span:first-child]:left-auto"
                >
                    <template #indicator-icon
                        ><DynamicIcon name="check" class="size-4 text-sky-500"
                    /></template>
                    <span class="flex min-w-0 items-center gap-2">
                        <CountryFlag
                            v-if="language.flag"
                            :code="language.flag"
                        />
                        <DynamicIcon
                            v-else
                            name="languages"
                            class="size-4 text-muted-foreground"
                        />
                        <span class="truncate">{{ language.label }}</span>
                        <span
                            v-if="invalidLocales?.includes(language.code)"
                            class="size-2 shrink-0 rounded-full bg-destructive"
                            :title="__('common_ui.error')"
                            aria-hidden="true"
                        />
                        <span
                            v-if="invalidLocales?.includes(language.code)"
                            class="sr-only"
                            >{{ __('common_ui.error') }}</span
                        >
                    </span>
                </DropdownMenuRadioItem>
            </DropdownMenuRadioGroup>
        </DropdownMenuContent>
    </DropdownMenu>
</template>
