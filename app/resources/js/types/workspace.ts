import type { WorkspaceTheme } from './theme';

export type WorkspaceOrganization = {
    id: number;
    name: string;
    icon: string | null;
    logo: string | null;
    accentColor: string | null;
};

export type WorkspaceLocation = {
    id: number;
    name: string;
    icon: string | null;
    image: string | null;
};

export type WorkspaceNavItem = {
    key: string;
    label: string;
    icon: string;
    href: string | null;
    children: WorkspaceNavItem[];
};

export type WorkspaceNavGroup = {
    key: string;
    label: string;
    items: WorkspaceNavItem[];
};

export type WorkspaceCopy = {
    settings_title: string;
    settings_description: string;
    settings: string;
    more_settings: string;
    navigation: string;
    open_sidebar: string;
    close_sidebar: string;
    expand_sidebar: string;
    collapse_sidebar: string;
    location: string;
    locations: string;
    switch_location: string;
    all_locations: string;
    organization: string;
    organizations: string;
    organization_details: string;
    switch_organization: string;
    no_organization: string;
    coming_soon: string;
    language: string;
    theme: string;
    profile: string;
    security: string;
    appearance: string;
    mobile_tokens: string;
    logout: string;
    account: string;
    print: string;
    search: string;
    notifications: string;
    development: string;
    changelog?: string;
    dashboard_title: string;
    dashboard_description: string;
    welcome: string;
    skip: string;
};

export type WorkspaceData = {
    theme: WorkspaceTheme;
    accent: {
        global: string | null;
        effective: string | null;
        canEditGlobal: boolean;
    };
    copy: WorkspaceCopy;
    groups: WorkspaceNavGroup[];
    footerItems: WorkspaceNavItem[];
    organizations: WorkspaceOrganization[];
    canViewOrganizations: boolean;
    canViewActiveOrganization: boolean;
    activeOrganizationId: number | null;
    canPrint?: boolean;
    locations: WorkspaceLocation[];
    activeLocationId: number | null;
    canViewLocations: boolean;
    version: string | null;
};
