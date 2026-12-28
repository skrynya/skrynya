import { computed, onScopeDispose, ref, watch, type Ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { __ } from '@/composables/useTranslation';
import {
    inspect as inspectBackup,
    restore as restoreBackup,
} from '@/routes/backups';
import type { BackupArchive, BackupPreview } from '@/types/backups';
import { backupHasMedia } from './backupPresentation';

type RestoreContext = {
    selected: BackupArchive | null;
    hasEncryptionKey: boolean;
};
type Inspection = { preview: BackupPreview; token: string };

function inspection(value: unknown): Inspection | null {
    if (
        !value ||
        typeof value !== 'object' ||
        !('token' in value) ||
        typeof value.token !== 'string' ||
        !value.token ||
        !('preview' in value)
    )
        return null;
    const preview = value.preview;
    if (!preview || typeof preview !== 'object') return null;
    const candidate = preview as Partial<BackupPreview>;
    if (
        typeof candidate.version !== 'string' ||
        (candidate.app_version !== null &&
            typeof candidate.app_version !== 'string') ||
        (candidate.created_at !== null &&
            typeof candidate.created_at !== 'string') ||
        (candidate.includes_media !== null &&
            typeof candidate.includes_media !== 'boolean') ||
        typeof candidate.legacy !== 'boolean' ||
        (candidate.legacy_organization !== null &&
            typeof candidate.legacy_organization !== 'string') ||
        !Array.isArray(candidate.remote_media_origins) ||
        !candidate.remote_media_origins.every(
            (origin) => typeof origin === 'string',
        ) ||
        typeof candidate.private_photos !== 'number' ||
        !Number.isFinite(candidate.private_photos) ||
        !candidate.stats ||
        typeof candidate.stats !== 'object' ||
        !Object.values(candidate.stats).every(
            (v) => typeof v === 'number' && Number.isFinite(v),
        ) ||
        (candidate.note !== null && typeof candidate.note !== 'string')
    )
        return null;
    return { token: value.token, preview: candidate as BackupPreview };
}

function csrfToken(): string {
    const cookie = document.cookie
        .split('; ')
        .find((v) => v.startsWith('XSRF-TOKEN='));
    return cookie ? decodeURIComponent(cookie.slice(11)) : '';
}

/** Archive confirmation and credentials are bound to exactly one inspected selection. */
export function useBackupRestore(props: RestoreContext, open: Ref<boolean>) {
    const file = ref<File | null>(null);
    const preview = ref<BackupPreview | null>(null);
    const checking = ref(false);
    const inspectError = ref('');
    const restoration = useForm({
        token: '',
        password: '',
        confirm: false,
        encryption_key: '',
        restore_media: true,
        remote_media_origin: '',
    });
    let request: AbortController | null = null;

    function invalidateInspection() {
        request?.abort();
        request = null;
        checking.value = false;
        preview.value = null;
        inspectError.value = '';
        restoration.token = '';
        restoration.password = '';
        restoration.confirm = false;
        restoration.remote_media_origin = '';
        restoration.restore_media = true;
    }
    function reset() {
        invalidateInspection();
        file.value = null;
        restoration.reset();
        restoration.clearErrors();
    }
    watch(
        [open, () => props.selected?.name],
        ([isOpen, selected], [, previous]) => {
            if (!isOpen || selected !== previous) reset();
        },
        { flush: 'sync' },
    );
    watch(() => restoration.encryption_key, invalidateInspection, {
        flush: 'sync',
    });
    onScopeDispose(reset);

    const busy = computed(() => checking.value || restoration.processing);
    const canInspect = computed(
        () =>
            Boolean(props.selected || file.value) &&
            (props.hasEncryptionKey || !!restoration.encryption_key),
    );
    const canRestore = computed(
        () =>
            !!preview.value &&
            !!restoration.token &&
            restoration.confirm &&
            !!restoration.password,
    );
    const submitDisabled = computed(() =>
        preview.value ? !canRestore.value : !canInspect.value,
    );

    function chooseFile(next: File | null) {
        invalidateInspection();
        restoration.clearErrors();
        file.value = next;
    }

    async function inspect() {
        if (!open.value || busy.value || !canInspect.value) return;
        invalidateInspection();
        restoration.clearErrors();
        const controller = new AbortController();
        request = controller;
        checking.value = true;
        const body = new FormData();
        if (props.selected) body.append('filename', props.selected.name);
        else if (file.value) body.append('file', file.value);
        if (restoration.encryption_key)
            body.append('encryption_key', restoration.encryption_key);
        try {
            const response = await fetch(inspectBackup.url(), {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': csrfToken(),
                },
                body,
                signal: controller.signal,
            });
            const data = await response.json();
            if (request !== controller || !open.value) return;
            if (!response.ok)
                throw new Error(
                    Object.values(data?.errors ?? {})
                        .flat()
                        .join(' ') || __('backup.errors.invalid_archive'),
                );
            const result = inspection(data);
            if (!result) throw new Error(__('backup.errors.invalid_archive'));
            preview.value = result.preview;
            restoration.token = result.token;
            restoration.restore_media = backupHasMedia(result.preview);
            restoration.remote_media_origin =
                result.preview.remote_media_origins.length === 1
                    ? result.preview.remote_media_origins[0]!
                    : '';
        } catch (error) {
            if (request === controller && open.value) {
                inspectError.value =
                    error instanceof Error
                        ? error.message
                        : __('backup.errors.invalid_archive');
            }
        } finally {
            if (request === controller) {
                request = null;
                checking.value = false;
            }
        }
    }
    function submit() {
        if (!open.value || busy.value || submitDisabled.value) return;
        if (!preview.value) {
            void inspect();
            return;
        }
        restoration
            .transform((data) => ({
                ...data,
                remote_media_origin: data.restore_media
                    ? data.remote_media_origin || null
                    : null,
                encryption_key: data.encryption_key || null,
            }))
            .post(restoreBackup.url(), {
                preserveScroll: true,
                onSuccess: () => {
                    open.value = false;
                },
            });
    }

    return {
        file,
        preview,
        checking,
        inspectError,
        restoration,
        busy,
        submitDisabled,
        chooseFile,
        inspect,
        submit,
    };
}
