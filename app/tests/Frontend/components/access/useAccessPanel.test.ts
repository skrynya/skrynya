import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';
import type { AccessPanelProps } from '@/types/access';
import { useAccessPanel } from '@/components/access/useAccessPanel';

const { get } = vi.hoisted(() => ({ get: vi.fn() }));
vi.mock('@inertiajs/vue3', () => ({ router: { get } }));
vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

type PanelProps = Parameters<typeof useAccessPanel>[0];
const row = { id: 202, name: 'Role' };
const rows: AccessPanelProps['rows'] = {
    data: [row],
    total: 1,
    current_page: 1,
    last_page: 1,
    prev_page_url: null,
    next_page_url: null,
};

function panelProps(overrides: Partial<PanelProps> = {}): PanelProps {
    return {
        kind: 'roles',
        organization: null,
        rows,
        search: '',
        canCreate: true,
        indexUrl: '/access/roles',
        ...overrides,
    };
}

let scope = effectScope();
beforeEach(() => {
    scope = effectScope();
    vi.clearAllMocks();
});
afterEach(() => scope.stop());

describe('access panel', () => {
    it('opens create, edit and remove with the correct selection', () => {
        const panel = scope.run(() => useAccessPanel(panelProps()))!;
        panel.remove(row);
        expect(panel.open.value).toBe(true);
        expect(panel.selected.value).toEqual(row);
        expect(panel.removing.value).toBe(true);
        panel.edit(row);
        expect(panel.removing.value).toBe(false);
        panel.create();
        expect(panel.selected.value).toBeNull();
        expect(panel.removing.value).toBe(false);
    });

    it('does not open a create modal without permission or for permissions', () => {
        const denied = scope.run(() =>
            useAccessPanel(panelProps({ canCreate: false })),
        )!;
        denied.create();
        expect(denied.open.value).toBe(false);
        const permissions = scope.run(() =>
            useAccessPanel(panelProps({ kind: 'permissions' })),
        )!;
        permissions.create();
        expect(permissions.open.value).toBe(false);
        expect(permissions.createLabel.value).toBeNull();
    });

    it('closes stale dialogs and updates search and labels when scope changes', async () => {
        const props = reactive(panelProps());
        const panel = scope.run(() => useAccessPanel(props))!;
        panel.edit(row);
        props.kind = 'users';
        props.organization = { id: 101, name: 'Organization' };
        props.search = 'member';
        await nextTick();
        expect(panel.open.value).toBe(false);
        expect(panel.searchValue.value).toBe('member');
        expect(panel.title.value).toBe('access.members');
        expect(panel.createLabel.value).toBe('access.add_member');
        expect(panel.resultCount.value).toBe(1);
    });

    it('preserves the organization tab when searching and resetting', () => {
        const panel = scope.run(() =>
            useAccessPanel(
                panelProps({
                    organization: { id: 101, name: 'Organization' },
                    indexUrl: '/organizations/101',
                    tab: 'roles',
                }),
            ),
        )!;
        panel.searchValue.value = 'editor';
        panel.search();
        expect(get).toHaveBeenLastCalledWith(
            '/organizations/101',
            { search: 'editor', tab: 'roles' },
            { preserveState: true, preserveScroll: true, replace: true },
        );
        panel.searchValue.value = '';
        panel.search();
        expect(get).toHaveBeenLastCalledWith(
            '/organizations/101',
            { search: undefined, tab: 'roles' },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    });
});
