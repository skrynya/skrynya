import type { DeleteConfirmation } from '@/types/delete-confirmation';
import type { IconPickerCopy } from '@/components/IconPicker.vue';

export type AccessKind = 'users' | 'roles' | 'permissions';
export type AccessOrganization = { id: number; name: string } | null;
export type PermissionTone =
    | 'neutral'
    | 'sky'
    | 'emerald'
    | 'amber'
    | 'red'
    | 'violet'
    | 'indigo';
export type PermissionPresentation = {
    groupIcon: string;
    icon: string;
    tone: PermissionTone;
};
export type AccessOption = {
    id: number;
    name: string;
    assignable: boolean;
    presentation?: PermissionPresentation;
};
export type AccessRow = {
    id: number;
    name: string;
    icon?: string | null;
    presentation?: PermissionPresentation;
    email?: string | null;
    verified?: boolean;
    roles?: string[];
    roleIds?: number[];
    permissionIds?: number[];
    permissionsCount?: number;
    usersCount?: number;
    owner?: boolean;
    protected?: boolean;
    requiredPermissionIds?: number[];
    editable?: boolean;
    deletable?: boolean;
};
export type AccessPage = {
    data: AccessRow[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type AccessPanelProps = {
    kind: AccessKind;
    organization: AccessOrganization;
    rows: AccessPage;
    roles: AccessOption[];
    permissions: AccessOption[];
    search: string;
    canCreate: boolean;
    deleteDialog: DeleteConfirmation | null;
    iconCopy: IconPickerCopy;
    visibleKinds: AccessKind[];
    counts: Partial<Record<AccessKind, number>>;
};
