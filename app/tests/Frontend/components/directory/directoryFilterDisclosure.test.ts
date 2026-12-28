import { describe, expect, it, vi } from 'vite-plus/test';
import { reactive, createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DirectoryFilterGroups from '@/components/directory/DirectoryFilterGroups.vue';
import { visibleDirectoryFilterGroups } from '@/components/directory/directoryFilterOptions';
import { useDirectoryFilterDisclosure } from '@/components/directory/useDirectoryFilterDisclosure';
import type {
    DirectoryFilterGroup,
    FilterValue,
} from '@/types/directory-filters';

vi.mock('@/components/CountryFlag.vue', () => ({
    default: {
        props: ['code'],
        setup: (props: { code: string }) => () =>
            h('span', { 'data-flag': props.code }),
    },
}));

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

it('renders a localized country option with its flag and retains the selected code', async () => {
    const countries: DirectoryFilterGroup[] = [
        {
            key: 'attribute__origin',
            label: 'Країна виробництва',
            icon: 'globe',
            kind: 'choice',
            options: [
                { value: null, label: 'Усі', icon: 'layers', count: null },
                {
                    value: 'IL',
                    label: 'Ізраїль',
                    icon: 'globe',
                    flag: 'IL',
                    count: 1,
                },
            ],
        },
    ];
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(DirectoryFilterGroups, {
                    groups: countries,
                    values: { attribute__origin: 'IL' },
                }),
        }),
    );
    expect(html).toContain('data-flag="IL"');
    expect(html).toContain('Ізраїль');
    expect(html).toContain('aria-pressed="true"');
});

it('renders an explicit option icon on its colored fill and preserves color-only swatches', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(DirectoryFilterGroups, {
                    groups: [
                        {
                            key: 'attribute__platform',
                            label: 'Platform',
                            icon: 'layers',
                            kind: 'choice',
                            options: [
                                {
                                    value: 'console',
                                    label: 'Console',
                                    icon: 'gamepad-2',
                                    color: '#123456',
                                    foregroundColor: '#abcdef',
                                    colorMode: 'fill',
                                    count: 16,
                                },
                                {
                                    value: 'blue',
                                    label: 'Blue',
                                    icon: 'palette',
                                    color: '#0000ff',
                                    count: 4,
                                },
                            ],
                        },
                    ],
                    values: { attribute__platform: 'console' },
                }),
        }),
    );
    expect(html).toContain('background-color:#123456;color:#abcdef');
    expect(html).toContain('lucide-gamepad-2');
    expect(html).toContain(
        'rounded-full border border-border" style="background-color:#0000ff;',
    );
});

it('renders a brand logo instead of its fallback icon, and uses the brand color for icon-only options', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(DirectoryFilterGroups, {
                    groups: [
                        {
                            key: 'brand_id',
                            label: 'Brands',
                            icon: 'bookmark',
                            kind: 'choice',
                            options: [
                                {
                                    value: 1,
                                    label: 'Brand with logo',
                                    icon: 'award',
                                    image: '/brands/1/images/image',
                                    color: '#ff0000',
                                    colorMode: 'icon',
                                    count: 12,
                                },
                                {
                                    value: 2,
                                    label: 'Brand with icon',
                                    icon: 'gamepad-2',
                                    color: '#123456',
                                    colorMode: 'icon',
                                    count: 2,
                                },
                            ],
                        },
                    ],
                    values: { brand_id: 1 },
                }),
        }),
    );
    expect(html).toContain('src="/brands/1/images/image"');
    expect(html).toContain('object-contain');
    expect(html).not.toContain('lucide-award');
    expect(html).toContain('lucide-gamepad-2');
    expect(html).toContain('bg-transparent');
    expect(html).toContain('style="color:#123456;"');
    expect(html).not.toContain('background-color:#123456');
});
