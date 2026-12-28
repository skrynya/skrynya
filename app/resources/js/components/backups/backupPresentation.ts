import { __, getCurrentLocale } from '@/composables/useTranslation';
import type { BackupPreview, BackupRun } from '@/types/backups';

export function backupDate(value: number | string | null): string {
    if (value === null) return '—';
    const date = new Date(typeof value === 'number' ? value * 1000 : value);
    if (!Number.isFinite(date.getTime())) return '—';
    return new Intl.DateTimeFormat(getCurrentLocale(), {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(date);
}

export function backupSize(value: number): string {
    return (
        new Intl.NumberFormat(getCurrentLocale(), {
            maximumFractionDigits: 1,
        }).format(value / 1048576) + ' MB'
    );
}

export function backupKeyHint(configured: boolean): string {
    return __('backup.' + (configured ? 'key_configured' : 'key_required'));
}

export function hasActiveBackup(runs: BackupRun[]): boolean {
    return runs.some(
        ({ status }) => status === 'queued' || status === 'running',
    );
}

export function backupHasMedia(preview: BackupPreview): boolean {
    return (
        preview.includes_media ||
        preview.private_photos > 0 ||
        preview.remote_media_origins.length > 0
    );
}

export function backupRecordCount(preview: BackupPreview): number {
    return Object.entries(preview.stats)
        .filter(
            ([key]) =>
                !key.startsWith('media_') &&
                !key.startsWith('directory_photos_'),
        )
        .reduce((total, [, count]) => total + count, 0);
}
