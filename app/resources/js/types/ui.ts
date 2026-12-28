export type AvatarColorMode = 'fill' | 'icon';

export type Appearance = 'light' | 'dark' | 'system';
export type ResolvedAppearance = 'light' | 'dark';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type DirectoryPage = {
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type SectionNavigationOption = {
    key: string;
    label: string;
    icon: string;
    count?: number | null;
    requiredHint?: string;
};

export type NavigationEntry = SectionNavigationOption & { href: string };

export type DirectoryRowAction = { key: string; label: string; icon: string };

export type DirectorySortOption = {
    value: string;
    label: string;
    displayLabel?: string;
    icon?: string;
};
