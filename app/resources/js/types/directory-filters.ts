import type { AvatarColorMode } from './ui';

export type FilterValue = string | number | boolean | null;
export type DirectoryFilterOption = {
    key?: string;
    value: FilterValue;
    label: string;
    icon: string;
    image?: string | null;
    color?: string;
    foregroundColor?: string;
    colorMode?: 'swatch' | AvatarColorMode;
    flag?: string;
    count: number | null;
};
export type DirectoryFilterGroup = {
    key: string;
    label: string;
    icon: string;
    kind: 'choice' | 'flags';
    options: DirectoryFilterOption[];
};
