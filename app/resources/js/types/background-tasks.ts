import type { IconPickerCopy } from '@/components/IconPicker.vue';
import type { FormSchema } from '@/types/form-schema';

export type TaskStatus =
    | 'queued'
    | 'running'
    | 'completed'
    | 'failed'
    | 'cancelled';
export type TaskScope = { type: 'global' | 'organization'; id: string | null };
export type TaskRun = {
    id: number;
    key: string;
    name: string;
    icon: string;
    status: TaskStatus;
    trigger: 'scheduled' | 'manual' | 'retry';
    progress_percent: number | null;
    progress_current: number;
    progress_total: number | null;
    message: string | null;
    error_message: string | null;
    created_at: string | null;
    started_at: string | null;
    finished_at: string | null;
    duration_ms: number | null;
    stale: boolean;
    cancel_requested: boolean;
    can_retry: boolean;
    can_cancel: boolean;
    result: Record<string, unknown> | null;
};
export type BackgroundTask = {
    key: string;
    name: string;
    description: string | null;
    icon: string;
    color: string | null;
    category: string;
    schedule: string | null;
    schedule_type: 'cron' | 'rrule' | null;
    next_run_at: string | null;
    can_run: boolean;
    form: FormSchema | null;
    latest_run: TaskRun | null;
};
export type TaskHistory = {
    data: TaskRun[];
    current_page: number;
    last_page: number;
    total: number;
};

export type TaskHistoryFilter = {
    key: string | null;
    status: TaskStatus | null;
};

export type TaskDirectoryProps = {
    scope: TaskScope;
    availableScopes: TaskScope['type'][];
    organizationName: string | null;
    tasks: BackgroundTask[];
    stats: Record<TaskStatus | 'tasks', number>;
    history: TaskHistory;
    iconCopy: IconPickerCopy;
    filters: TaskHistoryFilter;
};
