import { describe, expect, it } from 'vite-plus/test';
import { reactive, createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DirectoryFilterGroups from '@/components/directory/DirectoryFilterGroups.vue';
import { visibleDirectoryFilterGroups } from '@/components/directory/directoryFilterOptions';
import { useDirectoryFilterDisclosure } from '@/components/directory/useDirectoryFilterDisclosure';
import type {
    DirectoryFilterGroup,
    FilterValue,
} from '@/types/directory-filters';

const groups: DirectoryFilterGroup[] = [
    {
        key: 'usage',
        label: 'Usage',
        icon: 'box',
        kind: 'choice',
        options: [
            { value: null, label: 'All', icon: 'layers', count: null },
            { value: 'used', label: 'Used', icon: 'check', count: 1 },
        ],
    },
    {
        key: 'structure',
        label: 'Structure',
        icon: 'folder',
        kind: 'flags',
        options: [
            {
                key: 'has_children',
                value: true,
                label: 'Children',
                icon: 'folder',
                count: 2,
            },
        ],
    },
];

describe('filter disclosure', () => {
    it('initially closes all unselected groups including default All', () => {
        const { opened } = useDirectoryFilterDisclosure(groups, {
            usage: null,
            has_children: false,
        });
        expect({ ...opened }).toEqual({ usage: false, structure: false });
        const active = useDirectoryFilterDisclosure(groups, {
            usage: 'used',
            has_children: true,
        });
        expect({ ...active.opened }).toEqual({ usage: true, structure: true });
    });

    it('updates on selection and clearing, without undoing unrelated manual expansion', () => {
        const values = reactive<Record<string, FilterValue>>({
            usage: null,
            has_children: false,
        });
        const { opened, toggle } = useDirectoryFilterDisclosure(groups, values);
        toggle('structure', true);
        values.usage = 'used';
        expect({ ...opened }).toEqual({ usage: true, structure: true });
        values.usage = null;
        expect({ ...opened }).toEqual({ usage: false, structure: true });
        values.has_children = true;
        values.has_children = false;
        expect({ ...opened }).toEqual({ usage: false, structure: false });
    });

    it('retains active zero-count flags and restores other counts without mutating the schema', () => {
        const flags: DirectoryFilterGroup[] = [
            {
                key: 'structure',
                label: 'Structure',
                icon: 'folder',
                kind: 'flags',
                options: [
                    {
                        key: 'selected',
                        value: true,
                        label: 'Selected',
                        icon: 'folder',
                        count: 0,
                    },
                    {
                        key: 'empty',
                        value: true,
                        label: 'Empty',
                        icon: 'folder',
                        count: 0,
                    },
                    {
                        key: 'unknown',
                        value: true,
                        label: 'Unknown',
                        icon: 'folder',
                        count: null,
                    },
                ],
            },
        ];
        expect(
            visibleDirectoryFilterGroups(flags, {
                selected: true,
            })[0]?.options.map((o) => o.key),
        ).toEqual(['selected', 'unknown']);
        expect(
            visibleDirectoryFilterGroups(flags, {
                selected: false,
            })[0]?.options.map((o) => o.key),
        ).toEqual(['unknown']);
        expect(flags[0]?.options).toHaveLength(3);
    });

    it('renders the group with a selected flag expanded and the other collapsed', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(DirectoryFilterGroups, {
                        groups,
                        values: { usage: null, has_children: true },
                    }),
            }),
        );
        expect(html).toContain('aria-expanded="true"');
        expect(html).toContain('aria-expanded="false"');
        expect(html).toContain('Children');
    });
});
