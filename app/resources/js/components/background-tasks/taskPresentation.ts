import type { TaskRun, TaskStatus } from '@/types/background-tasks';

export const taskStatuses: TaskStatus[] = [
    'queued',
    'running',
    'completed',
    'failed',
    'cancelled',
];

export function relativeNextRun(
    value: string | null,
    locale: string,
    now: number,
): string | null {
    if (!value) return null;
    const minutes = Math.max(0, Math.ceil((Date.parse(value) - now) / 60000));
    if (!Number.isFinite(minutes)) return null;
    const format = new Intl.RelativeTimeFormat(locale, {
        numeric: 'auto',
        style: 'short',
    });
    if (minutes < 60) return format.format(minutes, 'minute');
    if (minutes < 1440) return format.format(Math.floor(minutes / 60), 'hour');
    return format.format(Math.floor(minutes / 1440), 'day');
}

export function duration(ms: number | null, secondsLabel: string): string {
    if (ms === null) return '—';
    const seconds = Math.max(0, Math.floor(ms / 1000));
    const minutes = Math.floor(seconds / 60);
    return minutes > 0
        ? `${minutes}:${String(seconds % 60).padStart(2, '0')}`
        : `${(ms / 1000).toFixed(2)} ${secondsLabel}`;
}

export function runDuration(
    run: Pick<TaskRun, 'status' | 'started_at' | 'duration_ms'>,
    now: number,
    secondsLabel: string,
): string {
    if (run.status === 'running' && run.started_at) {
        const started = Date.parse(run.started_at);
        if (Number.isFinite(started))
            return duration(Math.max(0, now - started), secondsLabel);
    }
    return duration(run.duration_ms, secondsLabel);
}

export function runTimingMetrics(
    run: Pick<
        TaskRun,
        'created_at' | 'started_at' | 'finished_at' | 'duration_ms'
    >,
    formatDate: (value: string | null) => string,
    secondsLabel: string,
) {
    return [
        { key: 'created_at', value: formatDate(run.created_at) },
        { key: 'started_at', value: formatDate(run.started_at) },
        { key: 'finished_at', value: formatDate(run.finished_at) },
        { key: 'duration', value: duration(run.duration_ms, secondsLabel) },
    ];
}
