<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import SystemSettingsLayout from '@/components/system-settings/SystemSettingsLayout.vue';
import ReferenceRows from '@/components/system-settings/ReferenceRows.vue';
import ReferenceModal from '@/components/system-settings/ReferenceModal.vue';
import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DirectoryTab } from '@/components/directory/DirectoryNavigationLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import DirectorySearchBar from '@/components/directory/DirectorySearchBar.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/system-settings';
import type {
    ReferencePage,
    ReferenceRow,
    ReferenceEditSchema,
    ReferenceSort,
} from '@/types/system-settings';

const props = defineProps<{
    tabs: DirectoryTab[];
    section: string;
    search: string;
    rows: ReferencePage;
    sort: ReferenceSort;
    canCreate: boolean;
    createSchema: ReferenceEditSchema | null;
    canEdit: boolean;
    canDelete: boolean;
    deleteDialog: DeleteConfirmation | null;
    editSchema: ReferenceEditSchema | null;
    iconCopy: IconPickerCopy | null;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'system_settings', href: index() }] },
});

const activeTab = computed(() =>
    props.tabs.find((tab) => tab.key === props.section),
);
const unitTabs = computed(() =>
    ['units', 'unit-types'].includes(props.section)
        ? props.tabs.filter((tab) => ['units', 'unit-types'].includes(tab.key))
        : [],
);
const searchValue = ref(props.search);
const sortValue = ref(props.sort);
const sorts: ReferenceSort[] = ['name-asc', 'name-desc', 'newest', 'oldest'];
const selected = ref<ReferenceRow | null>(null);
const removing = ref(false);
const creating = ref(false);
const modalOpen = ref(false);
function edit(row: ReferenceRow, remove = false) {
    creating.value = false;
    selected.value = row;
    removing.value = remove;
    modalOpen.value = true;
}
function create() {
    selected.value = null;
    removing.value = false;
    creating.value = true;
    modalOpen.value = true;
}

watch(
    () => props.section,
    () => {
        modalOpen.value = false;
    },
);
function changeSort(value: string) {
    if (!sorts.includes(value as ReferenceSort)) return;
    sortValue.value = value as ReferenceSort;
    search();
}
watch(
    () => [props.section, props.search, props.sort],
    () => {
        searchValue.value = props.search;
        sortValue.value = props.sort;
    },
);

function search() {
    if (!activeTab.value) return;
    router.get(
        activeTab.value.href,
        {
            search: searchValue.value.trim() || undefined,
            sort: sortValue.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <Head :title="activeTab?.label ?? __('system_settings.title')" />
    <SystemSettingsLayout :tabs="tabs" :active="section">
        <section v-if="activeTab" class="min-w-0">
            <header class="mb-5">
                <h2 class="text-xl font-bold text-card-foreground">
                    {{
                        unitTabs.length > 1
                            ? __('system_settings.sections.units')
                            : activeTab.label
                    }}
                </h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ __('system_settings.catalog_notice') }}
                </p>
                <nav
                    v-if="unitTabs.length > 1"
                    :aria-label="__('system_settings.sections.units')"
                    class="mt-4 inline-flex max-w-full gap-1 rounded-lg border border-border bg-muted/30 p-1"
                >
                    <Link
                        v-for="tab in unitTabs"
                        :key="tab.key"
                        :href="tab.href"
                        :aria-current="section === tab.key ? 'page' : undefined"
                        class="flex items-center gap-2 rounded-md px-3 py-2 text-sm font-medium"
                        :class="
                            section === tab.key
                                ? 'bg-card text-brand shadow-xs'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                    >
                        <DynamicIcon :name="tab.icon" class="size-4" />
                        {{ __('system_settings.measurement_tabs.' + tab.key) }}
                        <Badge
                            variant="secondary"
                            class="rounded-full px-2 text-xs tabular-nums"
                            >{{ tab.count }}</Badge
                        >
                    </Link>
                </nav>
            </header>
            <DirectorySearchBar
                v-model="searchValue"
                :result-count="props.search ? rows.total : undefined"
                @search="search"
            >
                <template #filters>
                    <Select
                        :model-value="sortValue"
                        @update:model-value="changeSort(String($event))"
                    >
                        <SelectTrigger
                            :aria-label="__('system_settings.sort.label')"
                            class="min-w-32"
                        >
                            <DynamicIcon name="arrow-down-up" class="size-4" />
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="value in sorts"
                                :key="value"
                                :value="value"
                                >{{
                                    __('system_settings.sort.' + value)
                                }}</SelectItem
                            >
                        </SelectContent>
                    </Select>
                </template>
                <template #actions>
                    <Button v-if="canCreate" type="button" @click="create">
                        <DynamicIcon name="plus" class="size-4" />
                        {{ __('system_settings.add_icon') }}
                    </Button>
                </template>
            </DirectorySearchBar>
            <ReferenceRows
                :rows="rows.data"
                :icons="section === 'icons'"
                :can-edit="canEdit"
                :can-delete="canDelete && !!deleteDialog"
                @edit="edit"
                @remove="edit($event, true)"
            />
            <ReferenceModal
                v-model:open="modalOpen"
                :row="selected"
                :section="section"
                :removing="removing"
                :delete-dialog="deleteDialog"
                :creating="creating"
                :schema="creating ? createSchema : editSchema"
                :icon-copy="iconCopy"
                :search="props.search"
                :sort="props.sort"
            />
            <DirectoryPagination :page="rows" />
        </section>
    </SystemSettingsLayout>
</template>
