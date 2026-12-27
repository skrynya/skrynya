export type FilterValue = string | number | boolean | null;
export type DirectoryFilterOption = {
    key?: string;
    value: FilterValue;
    label: string;
    icon: string;
    color?: string;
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
