import { expect, it } from 'vite-plus/test';
import { containerDetailNavigation } from '@/components/containers/containerDetailSections';
const t = (key: string) => key;
const base = {
    record: { href: '/containers/1/2', itemsCount: 0, childrenCount: 0 },
    canViewItems: true,
    canVisualize: false,
    canAddContents: true,
    activeSection: 'overview',
    allItemsCount: 0,
} satisfies Parameters<typeof containerDetailNavigation>[0];
it('hides empty tabs and offers an authorized add action', () => {
    const result = containerDetailNavigation(base, t);
    expect(result.entries.map((e) => e.key)).toEqual(['overview']);
    expect(result.actions[0]?.href).toBe('/containers/1/2?section=contents');
    expect(
        containerDetailNavigation(
            { ...base, activeSection: 'contents' },
            t,
        ).entries.map((e) => e.key),
    ).toEqual(['overview', 'contents']);
    expect(
        containerDetailNavigation({ ...base, canAddContents: false }, t)
            .actions,
    ).toEqual([]);
});
it('offers a separate all-items tab with the recursively counted placements and hides unauthorized content', () => {
    const data = {
        ...base,
        record: { ...base.record, itemsCount: 2, childrenCount: 3 },
        allItemsCount: 9,
    };
    const result = containerDetailNavigation(data, t);
    expect(result.entries.map((e) => e.key)).toEqual([
        'overview',
        'contents',
        'children',
        'all_contents',
    ]);
    expect(result.entries[3]).toMatchObject({
        count: 9,
        href: '/containers/1/2?section=all_contents',
    });
    expect(
        containerDetailNavigation(
            { ...data, canViewItems: false, canAddContents: false },
            t,
        ).entries.map((e) => e.key),
    ).toEqual(['overview', 'children']);
});

it('retains the explicit organization query when using code-based links', () => {
    const data = {
        ...base,
        record: {
            ...base.record,
            href: '/container/box/box-42?organization=1',
            itemsCount: 2,
            childrenCount: 1,
        },
        allItemsCount: 3,
    };
    expect(containerDetailNavigation(data, t).entries[3]?.href).toBe(
        '/container/box/box-42?organization=1&section=all_contents',
    );
});

it('showcases only a fully dimensioned container, including an empty one and code-based URL', () => {
    const data = {
        ...base,
        canVisualize: true,
        record: {
            ...base.record,
            href: '/container/box/box-42?organization=1',
        },
    };
    expect(containerDetailNavigation(data, t).entries).toMatchObject([
        { key: 'overview' },
        {
            key: 'layout',
            href: '/container/box/box-42?organization=1&section=layout',
        },
    ]);
    expect(
        containerDetailNavigation(
            { ...data, canVisualize: false },
            t,
        ).entries.map((entry) => entry.key),
    ).toEqual(['overview']);
});
