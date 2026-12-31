<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import HeaderAction from '@/components/workspace/HeaderAction.vue';
import { __ } from '@/composables/useTranslation';
import { useGlobalSearch, type SearchResult } from './useGlobalSearch';

defineProps<{ label: string }>();
const page = usePage();
const open = ref(false);
const organization = computed(() => page.props.workspace?.activeOrganizationId);
const user = computed(() => page.props.auth.user?.id);
const {
    query,
    groups,
    total,
    loading,
    failed,
    active,
    results,
    move,
    position,
    groupPages,
    recent,
    recentVisible,
    selectRecent,
    clearRecent,
} = useGlobalSearch(open, organization, user);
const { pages, loadingGroups, groupErrors, hasMore, loadMore } = groupPages;
function shortcut(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        open.value = !open.value;
    }
}
function visit(result?: SearchResult) {
    if (!result) return;
    open.value = false;
    query.value = '';
    router.visit(result.href);
}
function activate() {
    if (recentVisible.value) {
        if (recent.value[active.value])
            selectRecent(recent.value[active.value]);
    } else {
        visit(results.value[active.value]);
    }
}
watch(active, (value) =>
    document
        .getElementById(
            (recentVisible.value
                ? 'global-search-recent-'
                : 'global-search-option-') + value,
        )
        ?.scrollIntoView({ block: 'nearest' }),
);
onMounted(() => window.addEventListener('keydown', shortcut));
onUnmounted(() => window.removeEventListener('keydown', shortcut));
</script>

<template>
    <HeaderAction icon="search" :label="label" @click="open = true" />
    <Dialog v-model:open="open">
        <DialogContent
            class="gap-0 overflow-hidden p-0 sm:max-w-2xl"
            :show-close-button="false"
            :show-esc-badge="false"
        >
            <DialogTitle class="sr-only">{{
                __('global_search.title')
            }}</DialogTitle>
            <DialogDescription class="sr-only">{{
                __('global_search.description')
            }}</DialogDescription>
            <div class="flex items-center gap-3 border-b border-border p-4">
                <DynamicIcon
                    name="search"
                    class="size-5 text-muted-foreground"
                />
                <input
                    v-model="query"
                    class="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-muted-foreground"
                    :placeholder="__('global_search.placeholder')"
                    :aria-label="__('global_search.title')"
                    role="combobox"
                    :aria-expanded="results.length > 0 || recentVisible"
                    aria-controls="global-search-results"
                    :aria-activedescendant="
                        recentVisible
                            ? 'global-search-recent-' + active
                            : results.length
                              ? 'global-search-option-' + active
                              : undefined
                    "
                    autocomplete="off"
                    maxlength="100"
                    autofocus
                    @keydown.down.prevent="move(1)"
                    @keydown.up.prevent="move(-1)"
                    @keydown.enter.prevent="activate"
                />
                <button
                    type="button"
                    class="rounded border border-border px-2 py-1 text-xs text-muted-foreground"
                    @click="open = false"
                >
                    ESC
                </button>
            </div>
            <p
                v-if="!loading && !failed && total > 0"
                role="status"
                class="border-b border-border px-5 py-2 text-xs text-muted-foreground"
            >
                {{ __('global_search.total', { count: total }) }}
            </p>
            <div
                id="global-search-results"
                role="listbox"
                class="max-h-[65dvh] min-h-24 overflow-y-auto p-3"
            >
                <div
                    v-if="recentVisible"
                    role="group"
                    :aria-label="__('global_search.recent')"
                    class="space-y-1"
                >
                    <div
                        class="flex items-center justify-between gap-3 px-3 py-2"
                    >
                        <span
                            class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                            >{{ __('global_search.recent') }}</span
                        >
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            class="h-auto px-2 py-1 text-xs text-primary"
                            @click="clearRecent"
                            >{{ __('global_search.clear_recent') }}</Button
                        >
                    </div>
                    <button
                        v-for="(term, index) in recent"
                        :id="'global-search-recent-' + index"
                        :key="term"
                        type="button"
                        role="option"
                        :aria-selected="active === index"
                        class="flex w-full min-w-0 items-center gap-3 rounded-lg px-3 py-3 text-left text-sm"
                        :class="
                            active === index
                                ? 'bg-primary/10 text-primary'
                                : 'hover:bg-muted'
                        "
                        @mouseenter="active = index"
                        @click="selectRecent(term)"
                    >
                        <DynamicIcon
                            name="history"
                            class="size-5 shrink-0 text-muted-foreground"
                        />
                        <span class="min-w-0 flex-1 truncate">{{ term }}</span>
                    </button>
                </div>
                <p
                    v-else-if="query.trim().length < 2"
                    class="p-4 text-center text-sm text-muted-foreground"
                >
                    {{ __('global_search.prompt') }}
                </p>
                <p
                    v-else-if="loading"
                    role="status"
                    class="p-4 text-center text-sm text-muted-foreground"
                >
                    {{ __('global_search.loading') }}
                </p>
                <p
                    v-else-if="failed"
                    role="alert"
                    class="p-4 text-center text-sm text-destructive"
                >
                    {{ __('global_search.error') }}
                </p>
                <p
                    v-else-if="!groups.length"
                    role="status"
                    class="p-4 text-center text-sm text-muted-foreground"
                >
                    {{ __('global_search.empty') }}
                </p>
                <div
                    v-for="group in groups"
                    :key="group.key"
                    role="group"
                    :aria-label="group.label"
                    class="mb-3 last:mb-0"
                >
                    <div
                        class="flex items-center gap-2 px-3 py-2 text-xs font-semibold text-muted-foreground"
                    >
                        <DynamicIcon :name="group.icon" class="size-4" />{{
                            group.label
                        }}
                        <span
                            class="ml-auto rounded-full bg-muted px-2 py-0.5 tabular-nums"
                            >{{ group.total }}</span
                        >
                    </div>
                    <button
                        v-for="row in group.results"
                        :id="'global-search-option-' + position(group, row)"
                        :key="row.id"
                        type="button"
                        role="option"
                        :aria-selected="active === position(group, row)"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm"
                        :class="
                            active === position(group, row)
                                ? 'bg-primary/10 text-primary'
                                : 'hover:bg-muted'
                        "
                        @mouseenter="active = position(group, row)"
                        @click="visit(row)"
                    >
                        <img
                            v-if="row.image"
                            :src="row.image"
                            alt=""
                            class="size-9 rounded-md border border-border object-contain"
                        />
                        <span
                            v-else
                            class="flex size-9 shrink-0 items-center justify-center rounded-md bg-muted"
                            ><DynamicIcon :name="row.icon" class="size-5"
                        /></span>
                        <span class="min-w-0 flex-1 truncate"
                            >{{ row.name
                            }}<span
                                v-if="row.subtitle"
                                class="block truncate text-xs text-muted-foreground"
                                >{{ row.subtitle }}</span
                            ></span
                        >
                        <DynamicIcon
                            name="arrow-right"
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                    </button>
                    <Button
                        v-if="hasMore(group)"
                        type="button"
                        variant="ghost"
                        size="sm"
                        class="mt-1 w-full justify-center gap-2 text-primary"
                        :disabled="loadingGroups[group.key]"
                        @click="loadMore(group)"
                    >
                        <DynamicIcon
                            :name="
                                loadingGroups[group.key]
                                    ? 'loader-circle'
                                    : 'chevron-down'
                            "
                            class="size-4"
                            :class="{
                                'animate-spin': loadingGroups[group.key],
                            }"
                        />
                        {{
                            loadingGroups[group.key]
                                ? __('global_search.loading')
                                : pages[group.key]
                                  ? __('global_search.show_more', {
                                        count:
                                            group.total - group.results.length,
                                    })
                                  : __('global_search.show_all', {
                                        count: group.total,
                                    })
                        }}
                    </Button>
                    <p
                        v-if="groupErrors[group.key]"
                        role="alert"
                        class="px-3 py-1 text-xs text-destructive"
                    >
                        {{ __('global_search.error') }}
                    </p>
                </div>
            </div>
        </DialogContent>
    </Dialog>
</template>
