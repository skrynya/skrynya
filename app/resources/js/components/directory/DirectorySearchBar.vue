<script setup lang="ts">
import { __ } from '@/composables/useTranslation';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    resultCount?: number;
    compact?: boolean;
    searchLabel?: string;
    resetLabel?: string;
    resultLabel?: string;
    busy?: boolean;
}>();
const query = defineModel<string>({ required: true });
const emit = defineEmits<{ search: [] }>();

function submit() {
    if (!props.busy) emit('search');
}

function reset() {
    if (props.busy) return;
    query.value = '';
    emit('search');
}
</script>

<template>
    <div
        class="@container mb-5 flex flex-wrap items-center justify-between gap-3"
    >
        <form
            class="flex w-full min-w-0 items-center gap-2"
            :class="
                compact
                    ? 'flex-nowrap lg:w-auto'
                    : 'flex-wrap @min-[480px]:w-auto'
            "
            @submit.prevent="submit"
            :aria-busy="busy"
        >
            <slot name="leading" />
            <div
                class="relative min-w-0"
                :class="
                    compact
                        ? 'flex-1 lg:w-64 lg:flex-none'
                        : 'w-full @min-[480px]:w-64'
                "
            >
                <DynamicIcon
                    name="search"
                    class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                />
                <Input
                    v-model="query"
                    :aria-label="searchLabel ?? __('access.search')"
                    :placeholder="searchLabel ?? __('access.search')"
                    type="search"
                    enterkeyhint="search"
                    maxlength="100"
                    class="pl-9"
                    :class="
                        compact && query
                            ? 'pr-9 [&::-webkit-search-cancel-button]:appearance-none'
                            : ''
                    "
                />
                <Button
                    v-if="compact && query"
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    class="absolute top-0.5 right-0.5"
                    :aria-label="resetLabel ?? __('access.reset')"
                    :disabled="busy"
                    :title="resetLabel ?? __('access.reset')"
                    @click="reset"
                >
                    <DynamicIcon name="x" class="size-4" />
                </Button>
            </div>
            <slot name="filters" />
            <Button
                v-if="query && !compact"
                :disabled="busy"
                type="button"
                variant="ghost"
                @click="reset"
            >
                {{ resetLabel ?? __('access.reset') }}
            </Button>
        </form>
        <slot name="actions" />
        <Badge
            v-if="resultCount !== undefined"
            variant="secondary"
            class="rounded-full tabular-nums"
        >
            {{ resultLabel ?? __('access.total') }}: {{ resultCount }}
        </Badge>
    </div>
</template>
