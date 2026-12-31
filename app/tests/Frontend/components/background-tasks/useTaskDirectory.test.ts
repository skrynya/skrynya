import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { usePoll } from '@inertiajs/vue3';
import { useTaskDirectory } from '@/components/background-tasks/useTaskDirectory';
import { index } from '@/routes/background-tasks';
import type { TaskDirectoryProps, TaskRun } from '@/types/background-tasks';

const { get, reload } = vi.hoisted(() => ({ get: vi.fn(), reload: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({
    router: { get, reload },
    usePage: () => ({ props: { localization: { locale: 'en' } } }),
    usePoll: vi.fn(),
}));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

it('preserves polling, UI actions and the selected history record across refreshes', async () => {
    const scope = effectScope();
    const run = { id: 8, name: 'Backup', status: 'running' } as TaskRun;
    const props = reactive<TaskDirectoryProps>({
        scope: { type: 'organization', id: '7' },
        availableScopes: ['organization', 'global'],
        organizationName: 'First',
        tasks: [],
        stats: {
            tasks: 0,
            queued: 0,
            running: 1,
            completed: 0,
            failed: 0,
            cancelled: 0,
        },
        history: { data: [run], current_page: 1, last_page: 1, total: 1 },
        iconCopy: {
            choose: '',
            search: '',
            empty: '',
            clear: '',
            custom: '',
            sources: '',
            default_library: '',
            hint: '',
            help: '',
        },
        filters: { key: null, status: null },
    });
    const directory = scope.run(() => useTaskDirectory(props))!;
    expect(directory.hasActive.value).toBe(true);
    expect(usePoll).toHaveBeenCalledWith(5000, {
        only: [
            'scope',
            'availableScopes',
            'organizationName',
            'tasks',
            'stats',
            'history',
            'filters',
        ],
    });
    directory.filter('backup.create', 'running');
    expect(get).toHaveBeenLastCalledWith(
        index.url(),
        { scope: 'organization', key: 'backup.create', status: 'running' },
        { preserveState: true, preserveScroll: true, replace: true },
    );
    directory.showDetails(run);
    expect(directory.detailsOpen.value).toBe(true);
    expect(directory.selectedRun.value?.status).toBe('running');
    props.history.data = [{ ...run, status: 'completed' }];
    props.stats.running = 0;
    await nextTick();
    expect(directory.selectedRun.value?.status).toBe('completed');
    expect(directory.hasActive.value).toBe(false);
    directory.choose({ type: 'cancel', run });
    expect(directory.actionName.value).toBe('Backup');
    expect(directory.actionLabel.value).toBe('background_tasks.cancel_run');
    props.history.data = [];
    await nextTick();
    expect(directory.detailsOpen.value).toBe(false);
    directory.refresh();
    expect(reload).toHaveBeenCalledWith({
        only: [
            'scope',
            'availableScopes',
            'organizationName',
            'tasks',
            'stats',
            'history',
            'filters',
        ],
    });
    scope.stop();
});
