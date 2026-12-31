import { computed, ref, nextTick, watch } from 'vue';
import { router, usePage, usePoll } from '@inertiajs/vue3';
import { useNow } from '@vueuse/core';
import { useTaskActions } from './useTaskActions';
import { __ } from '@/composables/useTranslation';
import { index } from '@/routes/background-tasks';
import type {
    TaskDirectoryProps,
    TaskRun,
    TaskStatus,
} from '@/types/background-tasks';

export function useTaskDirectory(props: TaskDirectoryProps) {
    const page = usePage();
    const locale = computed(() => page.props.localization.locale);
    const now = useNow({ interval: 1000 });
    const clock = computed(() => now.value.getTime());
    const hasActive = computed(
        () => props.stats.running + props.stats.queued > 0,
    );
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
    return {
        locale,
        clock,
        hasActive,
        scheduled,
        open,
        busy,
        error,
        parameters,
        fields,
        supported,
        choose,
        submit,
        actionName,
        actionLabel,
        selectedRun,
        detailsOpen,
        showDetails,
        refresh,
        filter,
        selectMetric,
        formatDate,
    };
}
