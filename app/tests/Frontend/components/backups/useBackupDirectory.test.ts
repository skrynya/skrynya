import { effectScope, nextTick, reactive } from 'vue';
import { expect, it, vi } from 'vite-plus/test';
import { usePoll } from '@inertiajs/vue3';
import { useBackupDirectory } from '@/components/backups/useBackupDirectory';
import type { BackupPageProps } from '@/types/backups';

const { start, stop } = vi.hoisted(() => ({ start: vi.fn(), stop: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ usePoll: vi.fn(() => ({ start, stop })) }));
vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    getCurrentLocale: () => 'en',
}));

it('only polls while active and guards restore and delete actions', async () => {
    const scope = effectScope();
    const archive = { name: 'backup.zip', bytes: 12, modified: 123 };
    const props = reactive<BackupPageProps>({
        archives: [archive],
        runs: [],
        hasEncryptionKey: true,
        canCreate: true,
        canRestore: false,
        canDelete: false,
    });
    const directory = scope.run(() => useBackupDirectory(props))!;
    expect(usePoll).toHaveBeenCalledWith(
        3000,
        { only: ['archives', 'runs'] },
        { autoStart: false, background: 'continue', mode: 'rest' },
    );
    directory.openRestore(archive);
    directory.remove(archive);
    expect(directory.restoreOpen.value).toBe(false);
    expect(directory.deleteOpen.value).toBe(false);
    props.canRestore = props.canDelete = true;
    props.runs = [
        {
            id: 1,
            key: 'backup',
            status: 'running',
            message: null,
            created_at: '',
            result: null,
        },
    ];
    await nextTick();
    expect(start).toHaveBeenCalledOnce();
    directory.openRestore(null);
    directory.remove(archive);
    expect(directory.restoreOpen.value).toBe(false);
    expect(directory.deleteOpen.value).toBe(false);
    props.runs[0].status = 'completed';
    await nextTick();
    expect(stop).toHaveBeenCalledOnce();
    directory.openRestore(archive);
    directory.remove(archive);
    expect(directory.restoreArchive.value).toEqual(archive);
    expect(directory.deleteArchive.value).toEqual(archive);
    expect(directory.restoreOpen.value).toBe(true);
    expect(directory.deleteOpen.value).toBe(true);
    scope.stop();
});
