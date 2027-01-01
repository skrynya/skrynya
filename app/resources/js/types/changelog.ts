import type { EntityDirectoryData } from './entity-pages';

export type ChangelogRelease = {
    id: string;
    version: string;
    date: string;
    categories: Record<string, string[]>;
};

export type ChangelogPage = {
    currentVersion: string | null;
    locale: string;
    activeCategory: string;
    categories: string[];
    state: 'development' | 'ready' | 'unavailable';
    releases: EntityDirectoryData<ChangelogRelease>;
};
