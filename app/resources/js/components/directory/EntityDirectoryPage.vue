<script setup lang="ts" generic="T extends { id: number | string }">
import { computed, ref, watch } from 'vue';
import DirectorySelectionToolbar from './DirectorySelectionToolbar.vue';
import SelectedBulkActions from './SelectedBulkActions.vue';
import {
    bulkFields,
    bulkSelection,
    type BulkOperations,
} from './bulkOperations';
import { Head } from '@inertiajs/vue3';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import DirectoryLayout from './DirectoryLayout.vue';
import DirectoryCreateButton from './DirectoryCreateButton.vue';
import DirectorySearchBar from './DirectorySearchBar.vue';
import { visibleDirectoryFilterGroups } from './directoryFilterOptions';
import DirectoryFilterPanel from './DirectoryFilterPanel.vue';
import DirectorySortControl from './DirectorySortControl.vue';
import DirectoryPagination from './DirectoryPagination.vue';
import type {
    EntityDirectoryConfig,
    EntityDirectoryData,
} from '@/types/entity-pages';
import type { FilterValue } from '@/types/directory-filters';

const props = defineProps<{
    config: EntityDirectoryConfig;
    page: EntityDirectoryData<T>;
    bulk?: BulkOperations;
}>();
const query = defineModel<string>('query', { required: true });
defineEmits<{
    create: [];
    search: [];
    sort: [value: string];
    filter: [key: string, value: FilterValue];
    'reset-filters': [];
}>();
defineSlots<{
    card(props: {
        row: T;
        selection: {
            selectable: boolean;
            selected: boolean;
            selectBusy: boolean;
        };
        toggleSelection: () => void;
    }): unknown;
    actions?(): unknown;
    empty?(): unknown;
    dialogs?(): unknown;
    toolbar?(): unknown;
}>();
const bulkIds = ref<number[]>([]);
const bulkPage = computed(() => props.page.data.map((row) => Number(row.id)));
const bulkEnabled = computed(
    () =>
        !!props.bulk &&
        (props.bulk.canDelete || bulkFields(props.bulk).length > 0),
);
function clearBulk() {
    bulkIds.value = [];
}
function toggleBulk(id: number) {
    if (bulkEnabled.value) bulkIds.value = bulkSelection(bulkIds.value, [id]);
}
function selectionFor(row: T) {
    const selected = bulkIds.value.includes(Number(row.id));
    return {
        selectable: bulkEnabled.value,
        selected,
        selectBusy: !selected && bulkIds.value.length >= 100,
    };
}
watch(() => props.bulk?.organizationId, clearBulk);
watch(bulkEnabled, (enabled) => {
    if (!enabled) clearBulk();
});
const filter = computed(() => {
    const config = props.config.filter;
    if (!config) return undefined;
    const groups = visibleDirectoryFilterGroups(config.groups, config.values);
    return groups.length || config.activeCount || config.emptyLabel
        ? { ...config, groups }
        : undefined;
});
const gridClass = computed(() =>
    props.config.grid === 'cards'
        ? 'grid gap-5 sm:grid-cols-2 xl:grid-cols-3'
        : 'grid gap-3',
);
</script>

<template>
    <Head :title="config.title" />
    <DirectoryLayout :title="config.title" :description="config.description">
        <template #actions>
            <slot name="actions">
                <DirectoryCreateButton
                    v-if="config.create?.enabled"
                    :label="config.create.label"
                    :size="config.create.size"
                    @click="$emit('create')"
                />
            </slot>
        </template>
        <div
            class="grid items-start gap-5"
            :class="filter ? 'lg:grid-cols-[15rem_minmax(0,1fr)]' : ''"
        >
            <DirectoryFilterPanel
                v-if="filter"
                v-bind="filter"
                @change="(key, value) => $emit('filter', key, value)"
                @reset="$emit('reset-filters')"
            />
            <section class="min-w-0">
                <DirectorySearchBar
                    v-model="query"
                    :result-count="
                        config.search?.showCount === false
                            ? undefined
                            : page.total
                    "
                    :search-label="config.search?.label"
                    :reset-label="config.search?.resetLabel"
                    :result-label="config.search?.resultLabel"
                    :busy="config.search?.busy"
                    compact
                    @search="$emit('search')"
                >
                    <template #leading>
                        <DirectoryFilterPanel
                            v-if="filter"
                            v-bind="filter"
                            trigger-only
                            @change="
                                (key, value) => $emit('filter', key, value)
                            "
                            @reset="$emit('reset-filters')"
                        />
                    </template>
                    <template #filters>
                        <DirectorySortControl
                            v-if="config.sort"
                            :model-value="config.sort.value"
                            :options="config.sort.options"
                            :label="config.sort.label"
                            @update:model-value="$emit('sort', $event)"
                        />
                    </template>
                    <template v-if="$slots.toolbar || bulk" #actions>
                        <slot name="toolbar" />
                        <DirectorySelectionToolbar
                            v-if="bulkEnabled"
                            :selected-ids="bulkIds"
                            :page-ids="bulkPage"
                            :busy="false"
                            :limit="100"
                            @toggle-page="
                                bulkIds = bulkSelection(bulkIds, bulkPage)
                            "
                            @clear="clearBulk"
                        />
                        <SelectedBulkActions
                            v-if="bulk && bulkEnabled"
                            :config="bulk"
                            :ids="bulkIds"
                            @success="
                                (removing) => {
                                    if (removing) clearBulk();
                                }
                            "
                        />
                    </template>
                </DirectorySearchBar>
                <div v-if="page.data.length" :class="gridClass">
                    <template v-for="row in page.data" :key="row.id">
                        <slot
                            name="card"
                            :row="row"
                            :selection="selectionFor(row)"
                            :toggle-selection="() => toggleBulk(Number(row.id))"
                        />
                    </template>
                </div>
                <slot v-else name="empty">
                    <div
                        class="rounded-xl border border-dashed border-border bg-muted/20 p-12 text-center"
                    >
                        <DynamicIcon
                            :name="config.empty.icon"
                            class="mx-auto mb-3 size-8 text-muted-foreground"
                        />
                        <h2 class="font-semibold">{{ config.empty.title }}</h2>
                        <p
                            v-if="config.empty.description"
                            class="mt-1 text-sm text-muted-foreground"
                        >
                            {{ config.empty.description }}
                        </p>
                        <Button
                            v-if="
                                config.create?.enabled &&
                                config.create.showInEmpty
                            "
                            class="mt-4"
                            type="button"
                            variant="outline"
                            @click="$emit('create')"
                            ><DynamicIcon name="plus" />{{
                                config.create.label
                            }}</Button
                        >
                    </div>
                </slot>
                <DirectoryPagination
                    :page="page"
                    v-bind="config.pagination"
                    :preserve-state="bulkEnabled || undefined"
                />
            </section>
        </div>
    </DirectoryLayout>
    <slot name="dialogs" />
</template>
