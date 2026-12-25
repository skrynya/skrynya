<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import {
    PopoverRoot,
    PopoverTrigger,
    PopoverPortal,
    PopoverContent,
} from 'reka-ui';
import DynamicIcon from '@/components/DynamicIcon.vue';
import IconPickerHint from '@/components/IconPickerHint.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    isSelectableIcon,
    normalizeIconName,
} from '@/composables/useDynamicIcon';

export type IconPickerCopy = {
    choose: string;
    search: string;
    empty: string;
    clear: string;
    custom: string;
    sources: string;
    default_library: string;
    hint: string;
    help: string;
};

const props = withDefaults(
    defineProps<{
        triggerId?: string;
        fallback?: string;
        disabled?: boolean;
        compact?: boolean;
        showHelp?: boolean;
        compactSmall?: boolean;
        allowClear?: boolean;
        labels: IconPickerCopy;
    }>(),
    {
        fallback: 'image',
        disabled: false,
        compact: false,
        showHelp: true,
        compactSmall: false,
        allowClear: false,
    },
);

const selected = defineModel<string>({ default: '' });
const open = ref(false);
const query = ref('');
const page = usePage();
const choices = computed(() => page.props.iconChoices ?? []);
const filtered = computed(() =>
    choices.value.filter((name) =>
        name.toLowerCase().includes(query.value.trim().toLowerCase()),
    ),
);
const custom = computed(() => {
    const value = query.value.trim();
    return value && isSelectableIcon(value) && !choices.value.includes(value)
        ? value
        : '';
});
watch(open, (value) => {
    if (!value) query.value = '';
});

function select(name: string) {
    if (props.disabled) return;
    selected.value = name.includes(':') ? name : normalizeIconName(name);
    open.value = false;
}
function submitSearch() {
    if (filtered.value.length === 1) select(filtered.value[0]!);
    else if (custom.value) select(custom.value);
}
</script>

<template>
    <div
        :class="
            compact
                ? 'inline-flex items-center gap-1'
                : 'flex w-full min-w-0 items-center gap-2'
        "
    >
        <PopoverRoot v-model:open="open">
            <PopoverTrigger as-child :disabled="disabled">
                <Button
                    :id="triggerId"
                    type="button"
                    variant="outline"
                    :size="
                        compact
                            ? compactSmall
                                ? 'icon-sm'
                                : 'icon'
                            : 'default'
                    "
                    :disabled="disabled"
                    :class="
                        compact ? '' : 'h-11 min-w-0 flex-1 justify-between'
                    "
                    :aria-label="labels.choose"
                >
                    <DynamicIcon
                        :name="selected"
                        :fallback="fallback"
                        class="size-4 shrink-0 text-muted-foreground"
                    />
                    <span v-if="!compact" class="flex-1 truncate text-left">{{
                        selected || labels.choose
                    }}</span>
                    <DynamicIcon
                        v-if="!compact"
                        name="chevron-down"
                        class="size-4 text-muted-foreground"
                    />
                </Button>
            </PopoverTrigger>
            <PopoverPortal>
                <PopoverContent
                    side="bottom"
                    align="start"
                    :side-offset="6"
                    :collision-padding="12"
                    class="theme-workspace z-50 flex max-h-[min(28rem,var(--reka-popover-content-available-height))] max-w-[var(--reka-popover-content-available-width)] flex-col overflow-y-auto rounded-lg border border-border bg-popover p-3 text-popover-foreground shadow-lg outline-none"
                    :class="
                        compact
                            ? 'w-80'
                            : 'w-[var(--reka-popover-trigger-width)]'
                    "
                >
                    <Button
                        v-if="allowClear"
                        type="button"
                        variant="ghost"
                        class="mb-2 w-full shrink-0 justify-start"
                        @click="select('')"
                    >
                        <DynamicIcon name="ban" class="size-4" />{{
                            labels.clear
                        }}
                        <DynamicIcon
                            v-if="!selected"
                            name="check"
                            class="ml-auto size-4"
                        />
                    </Button>
                    <div class="relative mb-3 shrink-0">
                        <DynamicIcon
                            name="search"
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="query"
                            :placeholder="labels.search"
                            :aria-label="labels.search"
                            class="pl-9"
                            @keydown.enter.prevent="submitSearch"
                        />
                    </div>
                    <div
                        class="grid max-h-64 min-h-0 grid-cols-[repeat(auto-fill,minmax(2.5rem,1fr))] justify-items-center gap-1 overflow-y-auto p-1"
                    >
                        <Button
                            v-for="name in filtered"
                            :key="name"
                            type="button"
                            :variant="selected === name ? 'default' : 'ghost'"
                            size="icon"
                            :title="name"
                            :aria-label="name"
                            :aria-pressed="selected === name"
                            @click="select(name)"
                        >
                            <DynamicIcon :name="name" class="size-4" />
                        </Button>
                        <p
                            v-if="!filtered.length && !custom"
                            class="col-span-full py-3 text-center text-xs text-muted-foreground"
                        >
                            {{ labels.empty }}
                        </p>
                    </div>
                    <Button
                        v-if="custom"
                        type="button"
                        variant="ghost"
                        class="mt-2 w-full shrink-0 justify-start"
                        @click="select(custom)"
                    >
                        <DynamicIcon :name="custom" class="size-4" />
                        <span class="truncate"
                            >{{ labels.custom }}: {{ custom }}</span
                        >
                    </Button>
                </PopoverContent>
            </PopoverPortal>
        </PopoverRoot>
        <IconPickerHint v-if="showHelp" :labels="labels" :disabled="disabled" />
    </div>
</template>
