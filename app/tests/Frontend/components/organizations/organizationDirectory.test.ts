import { describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';
import { organizationDirectoryConfig } from '@/components/organizations/organizationDirectoryConfig';
import { useOrganizationDirectory } from '@/components/organizations/useOrganizationDirectory';
import type { OrganizationCopy, OrganizationRow } from '@/types/organizations';

const get = vi.hoisted(() => vi.fn());
const page = reactive({
    props: {
        workspace: { organizations: [{ id: 1 }], activeOrganizationId: 1 },
    },
});
vi.mock('@inertiajs/vue3', () => ({ router: { get }, usePage: () => page }));

const copy = {
    title: 'Organizations',
    description: 'Manage',
    add: 'Add',
    empty: 'Empty',
    search: 'Search',
    reset: 'Reset',
    previous: 'Previous',
    next: 'Next',
    page: 'Page',
} as OrganizationCopy;

describe('organization directory', () => {
    it('configures the existing localized organization grid and authorized create action', () => {
        const config = organizationDirectoryConfig(
            { copy, canCreate: true },
            true,
        );
        expect(config).toMatchObject({
            title: 'Organizations',
            grid: 'cards',
            create: { enabled: true, size: 'lg' },
            search: { label: 'Search', resetLabel: 'Reset', busy: true },
            pagination: {
                previous: 'Previous',
                next: 'Next',
                pageLabel: 'Page',
            },
        });
        expect(
            organizationDirectoryConfig({ copy, canCreate: false }, false)
                .create?.enabled,
        ).toBe(false);
    });

    it('preserves search and modal state, reflects membership, and prevents duplicate busy searches', async () => {
        get.mockClear();
        const props = reactive({ filters: { search: 'Home' } });
        const scope = effectScope();
        const directory = scope.run(() => useOrganizationDirectory(props))!;
        try {
            expect(directory.search.value).toBe('Home');
            expect(directory.isMember(1)).toBe(true);
            expect(directory.isMember(2)).toBe(false);
            expect(directory.isActive(1)).toBe(true);
            page.props.workspace.organizations = [{ id: 2 }];
            page.props.workspace.activeOrganizationId = 2;
            expect(directory.isActive(2)).toBe(true);
            expect(directory.isMember(1)).toBe(false);
            const row = { id: 2 } as OrganizationRow;
            directory.edit(row);
            expect(directory.open.value).toBe(true);
            expect(directory.selected.value).toEqual(row);
            directory.edit(null);
            expect(directory.selected.value).toBeNull();
            directory.applySearch();
            expect(get.mock.calls[0]?.[1]).toEqual({ search: 'Home' });
            const options = get.mock.calls[0]?.[2];
            options.onStart();
            expect(directory.busy.value).toBe(true);
            directory.applySearch();
            expect(get).toHaveBeenCalledOnce();
            options.onFinish();
            expect(directory.busy.value).toBe(false);
            props.filters.search = '';
            await nextTick();
            directory.applySearch();
            expect(get.mock.calls[1]?.[1]).toEqual({ search: undefined });
        } finally {
            scope.stop();
        }
    });
});
