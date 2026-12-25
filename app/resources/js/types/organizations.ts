import type { ThemeValue } from './theme';
import type { WorkspaceOrganization } from './workspace';
import type { FormSchemas } from './form-schema';
import type { IconPickerCopy } from '@/components/IconPicker.vue';

export type OrganizationRow = WorkspaceOrganization & {
    theme: ThemeValue;
    displayName: string;
    qrLogo: string | null;
    description: string | null;
    usersCount: number;
    rolesCount: number;
};

export type OrganizationList<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type OrganizationPage = OrganizationList<OrganizationRow>;

export type OrganizationDetail = OrganizationRow & {
    displayDescription: string | null;
};
export type OrganizationLocation = {
    id: number;
    name: string;
    code: string;
    type: 'internal' | 'external';
    icon: string | null;
    image: string | null;
    isActive: boolean;
    floorsCount: number | null;
};

export type OrganizationCopy = {
    back: string;
    overview: string;
    no_description: string;
    locations: string;
    locations_empty: string;
    locations_forbidden: string;
    permissions: string;
    floors: string;
    internal: string;
    external: string;
    enabled: string;
    disabled: string;
    title: string;
    description: string;
    add: string;
    edit: string;
    name: string;
    description_label: string;
    icon: string;
    logo: string;
    logo_choose: string;
    logo_remove: string;
    logo_hint: string;
    qr_logo: string;
    qr_logo_hint: string;
    invalid_logo: string;
    save: string;
    cancel: string;
    created: string;
    updated: string;
    empty: string;
    search: string;
    search_button: string;
    reset: string;
    users: string;
    roles: string;
    previous: string;
    next: string;
    page: string;
    active: string;
    not_member: string;
    switch: string;
};

export type OrganizationDirectoryProps = {
    organizations: OrganizationPage;
    filters: { search: string };
    canCreate: boolean;
    canEdit: boolean;
    copy: OrganizationCopy;
    iconCopy: IconPickerCopy;
    formSchemas: FormSchemas;
};
