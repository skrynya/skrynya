import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DirectoryCreateButton from '@/components/directory/DirectoryCreateButton.vue';
import DirectorySearchBar from '@/components/directory/DirectorySearchBar.vue';
import DirectoryFilterPanel from '@/components/directory/DirectoryFilterPanel.vue';
import { directorySortIcon } from '@/components/directory/directorySortIcons';
import { isSelectableIcon } from '@/composables/useDynamicIcon';
import DirectorySortControl from '@/components/directory/DirectorySortControl.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

describe('responsive directory actions', () => {
    it('keeps an accessible label for the compact mobile add button', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () => h(DirectoryCreateButton, { label: 'Add floor' }),
            }),
        );
        expect(html).toContain('aria-label="Add floor"');
        expect(html).toContain('max-sm:size-9');
        expect(html).toContain('max-sm:sr-only');
    });

    it('uses the native search action without a visible submit button', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () => h(DirectorySearchBar, { modelValue: 'Kitchen' }),
            }),
        );
        expect(html).toContain('<form');
        expect(html).toContain('type="search"');
        expect(html).toContain('enterkeyhint="search"');
        expect(html).not.toContain('type="submit"');
        expect(html).toContain('access.reset');
    });
    it('provides distinct sort icons with valid registered names and preserves explicit overrides', () => {
        const keys = [
            'order',
            'name-asc',
            'name-desc',
            'newest',
            'oldest',
            'number-asc',
            'number-desc',
            'code-asc',
            'code-desc',
            'floors-count',
            'rooms-count',
            'equipments-count',
            'containers-count',
            'items-count',
        ];
        const names = keys.map((value) =>
            directorySortIcon({ value, label: value }),
        );
        expect(new Set(names.slice(0, 5)).size).toBe(5);
        expect(names.every(isSelectableIcon)).toBe(true);
        expect(
            directorySortIcon({
                value: 'number-asc',
                label: 'Floor',
                icon: 'arrow-up',
            }),
        ).toBe('arrow-up');
        expect(directorySortIcon({ value: 'other', label: 'Other' })).toBe(
            'arrow-down-up',
        );
    });

    it('places mobile filter, search, and sorting controls in a single non-wrapping form', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(
                        DirectorySearchBar,
                        {
                            modelValue: 'Kitchen',
                            compact: true,
                            resultCount: 2,
                        },
                        {
                            leading: () =>
                                h(DirectoryFilterPanel, {
                                    title: 'Filters',
                                    description: 'Filter records',
                                    resetLabel: 'Reset filters',
                                    activeCount: 2,
                                    groups: [],
                                    values: {},
                                    triggerOnly: true,
                                }),
                            filters: () =>
                                h(DirectorySortControl, {
                                    label: 'Sort',
                                    modelValue: 'newest',
                                    options: [
                                        {
                                            value: 'newest',
                                            label: 'Newest first',
                                        },
                                    ],
                                }),
                        },
                    ),
            }),
        );
        expect(html).toContain('flex-nowrap');
        expect(html).toContain('aria-label="Filters: 2"');
        expect(html).toContain('aria-label="Sort: Newest first"');
        expect(html).toContain('hidden lg:inline');
        expect(html).toContain('aria-label="access.reset"');
        expect(html.indexOf('aria-label="Filters: 2"')).toBeLessThan(
            html.indexOf('type="search"'),
        );
        expect(html.indexOf('type="search"')).toBeLessThan(
            html.indexOf('aria-label="Sort: Newest first"'),
        );
    });
});
