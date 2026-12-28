import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { BreadcrumbItem } from './navigation';
import type {
    AvatarColorMode,
    DirectoryPage,
    DirectorySortOption,
    NavigationEntry,
} from './ui';
import type { DirectoryFilterGroup, FilterValue } from './directory-filters';
import type { EntitySections } from './entity-sections';

export type EntityDirectoryData<T> = DirectoryPage & {
    data: T[];
    total: number;
};

export type DirectoryFilterConfig = {
    title: string;
    description: string;
    resetLabel: string;
    groups: DirectoryFilterGroup[];
    values: Record<string, FilterValue>;
    activeCount: number;
    emptyLabel?: string;
};

export type EntityDirectoryConfig = {
    title: string;
    description?: string;
    create?: {
        label: string;
        enabled: boolean;
        size?: 'default' | 'lg';
        showInEmpty?: boolean;
    };
    empty: { title: string; description?: string; icon: string };
    grid?: 'list' | 'cards';
    search?: {
        label?: string;
        resetLabel?: string;
        resultLabel?: string;
        busy?: boolean;
        showCount?: boolean;
    };
    filter?: DirectoryFilterConfig;
    sort?: { label: string; value: string; options: DirectorySortOption[] };
    pagination?: {
        previous?: string;
        next?: string;
        pageLabel?: string;
        preserveScroll?: boolean;
    };
};

export type EntityHeroConfig = {
    active?: boolean;
    cover?: string | null;
    image?: string | null;
    icon?: string | null;
    color?: string | null;
    colorMode?: AvatarColorMode;
    fallback: string;
    avatarCover?: boolean;
    breadcrumbs?: BreadcrumbItem[];
};

export type EntityDetailsSections =
    | { kind: 'related'; data: EntitySections }
    | {
          kind: 'custom';
          layout?: 'sidebar';
          entries: NavigationEntry[];
          active: string | null;
          label: string;
      };

export type EntityDetailsConfig = {
    title: string;
    backLabel: string;
    backHref: NonNullable<InertiaLinkProps['href']>;
    wide?: boolean;
    hero: EntityHeroConfig;
    actions?: { canEdit: boolean; canDelete: boolean };
    sections?: EntityDetailsSections;
};

export type EntityInformationFieldData = {
    label: string;
    value: string | null | undefined;
    icon: string;
    flag?: string | null;
    options?: {
        value: string;
        label: string;
        icon: string | null;
        color: string | null;
        foregroundColor: string | null;
    }[];
    avatar?: {
        image: string | null;
        icon: string | null;
        color: string | null;
    } | null;
};

export type EntityInformationEntry = EntityInformationFieldData & {
    key: string;
};
