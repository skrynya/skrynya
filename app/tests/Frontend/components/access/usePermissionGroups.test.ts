import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { effectScope, nextTick, reactive } from 'vue';
import { usePermissionGroups } from '@/components/access/usePermissionGroups';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => key,
}));

const rows = [
    { id: 1, name: 'items.view', roles: ['administrator'] },
    { id: 2, name: 'items.edit', roles: ['editor'] },
    { id: 3, name: 'roles.view', roles: [] },
];

let scope = effectScope();
beforeEach(() => {
    scope = effectScope();
});
afterEach(() => scope.stop());

describe('permission groups', () => {
    it('groups records by module while keeping role metadata', () => {
        const panel = scope.run(() => usePermissionGroups({ rows }))!;
        expect(panel.groups.value.map(({ key }) => key)).toEqual([
            'items',
            'roles',
        ]);
        expect(panel.groups.value[0]?.items).toEqual(rows.slice(0, 2));
    });

    it('collapses all if any group is open and expands all otherwise', () => {
        const panel = scope.run(() => usePermissionGroups({ rows }))!;
        panel.setOpen('items', false);
        expect(panel.anyOpen.value).toBe(true);
        panel.toggleAll();
        expect(panel.anyOpen.value).toBe(false);
        expect(panel.isOpen('roles')).toBe(false);
        panel.toggleAll();
        expect(panel.isOpen('items')).toBe(true);
        expect(panel.isOpen('roles')).toBe(true);
    });

    it('resets collapsed state when the returned results change', async () => {
        const props = reactive({ rows });
        const panel = scope.run(() => usePermissionGroups(props))!;
        panel.toggleAll();
        props.rows = rows.slice(0, 2);
        await nextTick();
        expect(panel.isOpen('items')).toBe(true);
        expect(panel.groups.value).toHaveLength(1);
    });
});
