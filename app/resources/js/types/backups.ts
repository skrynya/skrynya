export type BackupArchive = { name: string; bytes: number; modified: number };

export type BackupRun = {
    id: number;
    key: string;
    status: string;
    message: string | null;
    created_at: string;
    result: Record<string, unknown> | null;
};

export type BackupPreview = {
    version: string;
    app_version: string | null;
    created_at: string | null;
    includes_media: boolean | null;
    legacy: boolean;
    legacy_organization: string | null;
    remote_media_origins: string[];
    private_photos: number;
    stats: Record<string, number>;
    note: string | null;
};

export type BackupPageProps = {
    archives: BackupArchive[];
    runs: BackupRun[];
    hasEncryptionKey: boolean;
    canCreate: boolean;
    canRestore: boolean;
    canDelete: boolean;
};
