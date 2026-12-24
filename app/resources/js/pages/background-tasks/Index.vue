<script setup lang="ts">
import { computed, ref, nextTick, watch } from 'vue';
import { Head, Link, router, usePage, usePoll } from '@inertiajs/vue3';
import { useNow } from '@vueuse/core';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import TaskOverview from '@/components/background-tasks/TaskOverview.vue';
import TaskCatalogSection from '@/components/background-tasks/TaskCatalogSection.vue';
import TaskHistorySection from '@/components/background-tasks/TaskHistorySection.vue';
import TaskRunDetailsModal from '@/components/background-tasks/TaskRunDetailsModal.vue';
import { useTaskActions } from '@/components/background-tasks/useTaskActions';
import type { IconPickerCopy } from '@/components/IconPicker.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import SchemaFieldRenderer from '@/components/forms/SchemaFieldRenderer.vue';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/background-tasks';
import type {
    BackgroundTask,
    TaskScope,
    TaskStatus,
    TaskHistory,
    TaskRun,
} from '@/types/background-tasks';

const props = defineProps<{
    scope: TaskScope;
    availableScopes: TaskScope['type'][];
    organizationName: string | null;
    tasks: BackgroundTask[];
    stats: Record<TaskStatus | 'tasks', number>;
    history: TaskHistory;
    iconCopy: IconPickerCopy;
    filters: { key: string | null; status: TaskStatus | null };
}>();
defineOptions({
    layout: { breadcrumbs: [{ title: 'background_tasks', href: index() }] },
});
const page = usePage();
const locale = computed(() => page.props.localization.locale);
const now = useNow({ interval: 1000 });
const clock = computed(() => now.value.getTime());
const hasActive = computed(() => props.stats.running + props.stats.queued > 0);
const scheduled = computed(
    () => props.tasks.filter((task) => task.schedule !== null).length,
);
const {
    open,
    busy,
    error,
    action,
    parameters,
    fields,
    supported,
    choose,
    submit,
} = useTaskActions(() => props.scope);
const actionName = computed(() =>
    action.value?.type === 'run'
        ? action.value.task.name
        : (action.value?.run.name ?? ''),
);
const actionLabel = computed(() =>
    __(
        'background_tasks.' +
            (action.value?.type === 'cancel'
                ? 'cancel_run'
                : (action.value?.type ?? 'run')),
    ),
);
const detailId = ref<number | null>(null);
const detailsOpen = ref(false);
const selectedRun = computed(
    () =>
        props.history.data.find((run) => run.id === detailId.value) ??
        props.tasks.find((task) => task.latest_run?.id === detailId.value)
            ?.latest_run ??
        null,
);
function showDetails(run: TaskRun) {
    detailId.value = run.id;
    detailsOpen.value = true;
}
watch(selectedRun, (run) => {
    if (!run) detailsOpen.value = false;
});
const refreshProps = [
    'scope',
    'availableScopes',
    'organizationName',
    'tasks',
    'stats',
    'history',
    'filters',
];
usePoll(5000, { only: refreshProps });
function refresh() {
    router.reload({ only: refreshProps });
}
function filter(key: string | null, status: TaskStatus | null) {
    router.get(
        index.url(),
        {
            scope: props.scope.type,
            ...(key ? { key } : {}),
            ...(status ? { status } : {}),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
async function selectMetric(
    target: 'scheduled' | 'running' | 'completed' | 'failed',
) {
    if (target !== 'scheduled') filter(null, target);
    await nextTick();
    document
        .getElementById(
            target === 'scheduled'
                ? 'scheduled-tasks-section'
                : 'task-history-section',
        )
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}
function formatDate(value: string | null): string {
    return value
        ? new Intl.DateTimeFormat(locale.value, {
              dateStyle: 'short',
              timeStyle: 'short',
          }).format(new Date(value))
        : '—';
}
</script>

<template>
    <div
        class="mx-auto w-full max-w-[96rem] space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8"
    >
        <Head :title="__('background_tasks.title')" />
        <header
            class="flex flex-wrap items-center justify-between gap-4 border-b border-border pb-4"
        >
            <div class="flex items-center gap-3">
                <span
                    class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-tint/15 text-brand"
                    ><DynamicIcon name="clock" class="size-6"
                /></span>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1
                            class="text-2xl font-bold tracking-tight text-foreground"
                        >
                            {{ __('background_tasks.title') }}
                        </h1>
                        <Badge
                            variant="outline"
                            class="gap-1.5 border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300"
                            ><span
                                class="size-1.5 animate-pulse rounded-full bg-emerald-500"
                            />{{ __('background_tasks.live') }}</Badge
                        >
                    </div>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        {{ __('background_tasks.description') }}
                    </p>
                </div>
            </div>
            <Button variant="outline" size="sm" @click="refresh"
                ><DynamicIcon
                    name="refresh-cw"
                    :class="{ 'animate-spin': hasActive }"
                />{{ __('background_tasks.refresh') }}</Button
            >
        </header>
        <nav
            :aria-label="__('background_tasks.scope')"
            class="flex flex-wrap gap-2"
        >
            <Link
                v-for="tab in availableScopes"
                :key="tab"
                :href="index.url({ query: { scope: tab } })"
                class="rounded-lg border border-border px-4 py-2 text-sm font-medium"
                :class="
                    scope.type === tab
                        ? 'bg-card text-brand shadow-xs'
                        : 'text-muted-foreground'
                "
                :aria-current="scope.type === tab ? 'page' : undefined"
                >{{
                    tab === 'global'
                        ? __('background_tasks.global')
                        : organizationName
                }}</Link
            >
        </nav>
        <TaskOverview
            :scheduled="scheduled"
            :stats="stats"
            @select="selectMetric"
        />
        <TaskCatalogSection
            :key="scope.type + scope.id"
            :tasks="tasks"
            :busy="busy"
            :format-date="formatDate"
            :now="clock"
            :locale="locale"
            @run="choose({ type: 'run', task: $event })"
            @details="showDetails"
        />
        <TaskHistorySection
            :tasks="tasks"
            :history="history"
            :scope="scope"
            :filters="filters"
            :busy="busy"
            :format-date="formatDate"
            :now="clock"
            @filter="filter"
            @details="showDetails"
            @retry="choose({ type: 'retry', run: $event })"
            @cancel="choose({ type: 'cancel', run: $event })"
        />
        <TaskRunDetailsModal
            v-model:open="detailsOpen"
            :run="selectedRun"
            :format-date="formatDate"
        />
        <FormDialog
            v-model:open="open"
            :title="actionLabel"
            :description="actionName"
            icon="clipboard-check"
            :cancel-label="__('access.cancel')"
            :submit-label="actionLabel"
            :busy="busy"
            :submit-disabled="!supported"
            @submit="submit"
        >
            <SchemaFieldRenderer
                v-for="field in fields"
                :id="'task-' + field.key"
                :key="field.key"
                :field="field"
                :icon-copy="iconCopy"
                v-model="parameters[field.key]"
                :disabled="busy"
            />
            <p v-if="!supported" role="alert" class="text-sm text-destructive">
                {{ __('background_tasks.unsupported') }}
            </p>
            <p v-if="error" role="alert" class="text-sm text-destructive">
                {{ __('background_tasks.errors.' + error) }}
            </p>
            <p
                v-if="!fields.length && !error"
                class="text-sm text-muted-foreground"
            >
                {{ __('background_tasks.confirm') }}
            </p>
        </FormDialog>
    </div>
</template>
