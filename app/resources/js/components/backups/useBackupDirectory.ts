import { usePoll } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { hasActiveBackup } from './backupPresentation';
import type { BackupArchive, BackupPageProps } from '@/types/backups';

export function useBackupDirectory(props: BackupPageProps) {
    const active = computed(() => hasActiveBackup(props.runs));
    const { start, stop } = usePoll(
        3000,
        { only: ['archives', 'runs'] },
        { autoStart: active.value, background: 'continue', mode: 'rest' },
    );
    watch(active, (value) => (value ? start() : stop()));
    const createOpen = ref(false);
    const restoreOpen = ref(false);
    const deleteOpen = ref(false);
    const restoreArchive = ref<BackupArchive | null>(null);
    const deleteArchive = ref<BackupArchive | null>(null);
    function openRestore(archive: BackupArchive | null) {
        if (!props.canRestore || active.value) return;
        restoreArchive.value = archive;
        restoreOpen.value = true;
    }
    function remove(archive: BackupArchive) {
        if (!props.canDelete || active.value) return;
        deleteArchive.value = archive;
        deleteOpen.value = true;
    }
    return {
        active,
        createOpen,
        restoreOpen,
        deleteOpen,
        restoreArchive,
        deleteArchive,
        openRestore,
        remove,
    };
}
