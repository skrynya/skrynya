import type { DirectoryPage } from '@/types/ui';

export type MobileToken = {
    id: number;
    name: string;
    created_at: string | null;
    last_used_at: string | null;
    expires_at: string | null;
    expired: boolean;
};

export type MobileTokenPage = DirectoryPage & {
    data: MobileToken[];
    total: number;
};
