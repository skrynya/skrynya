import type { AvatarColorMode, DirectoryPage } from '@/types/ui';

export type EntitySectionAction = { key: string; label: string; icon: string };
export type EntitySectionEntry = {
    key: string;
    label: string;
    icon: string;
    emptyLabel: string;
    count: number | null;
    href: string;
    action: EntitySectionAction | null;
};
export type EntitySectionRow = {
    id: number;
    name: string;
    icon?: string | null;
    color?: string | null;
    colorMode?: AvatarColorMode;
    isActive?: boolean;
    subtitle?: string | null;
    image?: string | null;
    stats?: { key: string; label: string; icon: string; count: number }[];
    href?: string | null;
};
export type EntitySectionPage = DirectoryPage & {
    data: EntitySectionRow[];
    total: number;
};
export type EntitySections = {
    sectionNavigation: EntitySectionEntry[];
    activeSection: string | null;
    sections: Partial<Record<string, EntitySectionPage>>;
};
