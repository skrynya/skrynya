import { afterEach, beforeEach, expect, it, vi } from 'vite-plus/test';
import { effectScope, reactive, ref } from 'vue';
import { useBackupRestore } from '@/components/backups/useBackupRestore';
import {
    backupDate,
    backupHasMedia,
    backupRecordCount,
    hasActiveBackup,
} from '@/components/backups/backupPresentation';
import type { BackupArchive, BackupPreview } from '@/types/backups';

type FormData = {
    token: string;
    password: string;
    confirm: boolean;
    encryption_key: string;
    restore_media: boolean;
    remote_media_origin: string;
};
const { sent, fetchMock } = vi.hoisted(() => ({
    sent: vi.fn(),
    fetchMock: vi.fn(),
}));
vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
    getCurrentLocale: () => 'uk',
}));
vi.mock('@inertiajs/vue3', () => ({
    useForm: (initial: FormData) => {
        const defaults = { ...initial };
        let transform: (data: FormData) => unknown = (data) => data;
        const form = reactive({
            ...defaults,
            processing: false,
            errors: {} as Record<string, string>,
            reset() {
                Object.assign(this, defaults);
                return this;
            },
            clearErrors() {
                this.errors = {};
                return this;
            },
            transform(callback: typeof transform) {
                transform = callback;
                return this;
            },
            post(url: string, options: unknown) {
                sent(
                    url,
                    transform({
                        token: this.token,
                        password: this.password,
                        confirm: this.confirm,
                        encryption_key: this.encryption_key,
                        restore_media: this.restore_media,
                        remote_media_origin: this.remote_media_origin,
                    }),
                    options,
                );
            },
        });
        return form;
    },
}));

const archive = (name: string): BackupArchive => ({
    name,
    bytes: 100,
    modified: 123,
});
const preview: BackupPreview = {
    version: '3.1.0',
    app_version: 'old',
    created_at: '2026-12-19T18:00:00Z',
    includes_media: false,
    legacy: true,
    legacy_organization: 'Org',
    remote_media_origins: ['https://storage.example.test'],
    private_photos: 3,
    stats: {
        items: 12,
        containers: 3,
        media_included: 4,
        directory_photos_included: 3,
    },
    note: null,
};
const response = (value: unknown, status = 200) =>
    new Response(JSON.stringify(value), { status });
function setup(selected: BackupArchive | null, hasEncryptionKey = true) {
    const props = reactive({ selected, hasEncryptionKey });
    const open = ref(true);
    const scope = effectScope();
    const state = scope.run(() => useBackupRestore(props, open))!;
    return { props, open, scope, ...state };
}
beforeEach(() => {
    sent.mockClear();
    fetchMock.mockReset();
    vi.stubGlobal('fetch', fetchMock);
    vi.stubGlobal('document', { cookie: 'XSRF-TOKEN=encoded%20token' });
});
afterEach(() => vi.unstubAllGlobals());

it('requires archive verification and explicit password confirmation before posting a restore', async () => {
    const state = setup(null, false);
    expect(state.submitDisabled.value).toBe(true);
    const file = new File(['fixture'], 'test.zip', { type: 'application/zip' });
    state.chooseFile(file);
    state.submit();
    expect(fetchMock).not.toHaveBeenCalled();
    state.restoration.encryption_key = 'test-key';
    fetchMock.mockResolvedValue(response({ preview, token: 'token-1' }));
    await state.inspect();
    const [url, request] = fetchMock.mock.calls[0]!;
    expect(url).toBe('/backups/inspect');
    expect(request.headers['X-XSRF-TOKEN']).toBe('encoded token');
    expect(request.credentials).toBe('same-origin');
    expect(request.body.get('file')).toBeInstanceOf(File);
    expect(request.body.get('filename')).toBeNull();
    expect(request.body.get('encryption_key')).toBe('test-key');
    expect(state.preview.value).toEqual(preview);
    expect(state.restoration.restore_media).toBe(true);
    expect(state.restoration.remote_media_origin).toBe(
        'https://storage.example.test',
    );
    state.submit();
    expect(sent).not.toHaveBeenCalled();
    state.restoration.password = 'test-password';
    state.submit();
    expect(sent).not.toHaveBeenCalled();
    state.restoration.confirm = true;
    state.restoration.restore_media = false;
    state.submit();
    expect(sent).toHaveBeenCalledWith(
        '/backups/restore',
        {
            token: 'token-1',
            password: 'test-password',
            confirm: true,
            encryption_key: 'test-key',
            restore_media: false,
            remote_media_origin: null,
        },
        expect.objectContaining({ preserveScroll: true }),
    );
    sent.mock.calls[0]![2].onSuccess();
    expect(state.open.value).toBe(false);
    expect(state.restoration.token).toBe('');
    expect(state.restoration.password).toBe('');
    expect(state.restoration.encryption_key).toBe('');
    expect(state.file.value).toBeNull();
    scopeCleanup(state);
});

function scopeCleanup(state: ReturnType<typeof setup>) {
    state.scope.stop();
}

it('aborts and disregards an obsolete inspection if the selected archive changes', async () => {
    const state = setup(archive('old.zip'));
    let resolveOld!: (result: Response) => void;
    fetchMock.mockImplementationOnce(
        () =>
            new Promise<Response>((resolve) => {
                resolveOld = resolve;
            }),
    );
    const old = state.inspect();
    const oldRequest = fetchMock.mock.calls[0]![1];
    expect(oldRequest.body.get('filename')).toBe('old.zip');
    expect(state.checking.value).toBe(true);
    state.props.selected = archive('new.zip');
    expect(oldRequest.signal.aborted).toBe(true);
    expect(state.checking.value).toBe(false);
    fetchMock.mockResolvedValueOnce(
        response({
            preview: { ...preview, legacy: false, legacy_organization: null },
            token: 'new-token',
        }),
    );
    await state.inspect();
    resolveOld(response({ preview, token: 'old-token' }));
    await old;
    expect(state.restoration.token).toBe('new-token');
    expect(state.preview.value?.legacy).toBe(false);
    state.restoration.password = 'temporary';
    state.restoration.confirm = true;
    state.restoration.encryption_key = 'changed';
    expect(state.preview.value).toBeNull();
    expect(state.restoration.token).toBe('');
    expect(state.restoration.password).toBe('');
    expect(state.restoration.confirm).toBe(false);
    expect(sent).not.toHaveBeenCalled();
    scopeCleanup(state);
});

it('rejects malformed or failed preview responses and never posts an unverified restore', async () => {
    const state = setup(archive('test.zip'));
    fetchMock.mockResolvedValueOnce(
        response({
            preview: { ...preview, remote_media_origins: null },
            token: 'invalid',
        }),
    );
    await state.inspect();
    expect(state.preview.value).toBeNull();
    expect(state.restoration.token).toBe('');
    expect(state.inspectError.value).toBe('backup.errors.invalid_archive');
    fetchMock.mockResolvedValueOnce(
        response({ errors: { file: ['Invalid archive'] } }, 422),
    );
    await state.inspect();
    expect(state.inspectError.value).toBe('Invalid archive');
    expect(sent).not.toHaveBeenCalled();
    state.open.value = false;
    expect(state.inspectError.value).toBe('');
    scopeCleanup(state);
});

it('counts records separately from included media and recognizes active background tasks', () => {
    expect(backupRecordCount(preview)).toBe(15);
    expect(backupHasMedia(preview)).toBe(true);
    expect(
        backupHasMedia({
            ...preview,
            private_photos: 0,
            remote_media_origins: [],
        }),
    ).toBe(false);
    const run = {
        id: 1,
        key: 'backups.create',
        message: null,
        result: null,
        created_at: '2026-12-19T18:00:00Z',
    };
    expect(hasActiveBackup([{ ...run, status: 'running' }])).toBe(true);
    expect(hasActiveBackup([{ ...run, status: 'queued' }])).toBe(true);
    expect(
        hasActiveBackup([
            { ...run, status: 'completed' },
            { ...run, status: 'failed' },
        ]),
    ).toBe(false);
});

it('accepts verified legacy manifests with optional metadata omitted by older exporters', async () => {
    const state = setup(archive('legacy.zip'));
    const older = {
        ...preview,
        app_version: null,
        created_at: null,
        includes_media: null,
    };
    fetchMock.mockResolvedValueOnce(
        response({ preview: older, token: 'legacy-token' }),
    );
    await state.inspect();
    expect(state.preview.value).toEqual(older);
    expect(state.restoration.restore_media).toBe(true);
    expect(backupDate(null)).toBe('—');
    expect(backupDate('unparseable date')).toBe('—');
    expect(sent).not.toHaveBeenCalled();
    scopeCleanup(state);
});
