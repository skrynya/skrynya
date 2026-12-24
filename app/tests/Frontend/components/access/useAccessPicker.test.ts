import {
    afterEach,
    beforeEach,
    describe,
    expect,
    it,
    vi,
} from 'vite-plus/test';
import { effectScope, nextTick, reactive, ref } from 'vue';
import { useAccessPicker } from '@/components/access/useAccessPicker';

vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) =>
        ({
            'access.module_items': 'Предмети',
            'access.operation_view': 'Перегляд',
            'access.operation_edit': 'Редагування',
        })[key] ?? key,
}));

const options = [
    { id: 1, name: 'items.view', assignable: true },
    { id: 2, name: 'items.edit', assignable: true },
    { id: 3, name: 'items.delete', assignable: false },
    { id: 4, name: 'roles.view', assignable: true },
];

let scope = effectScope();
beforeEach(() => {
    scope = effectScope();
});
afterEach(() => scope.stop());

describe('access picker', () => {
    it('groups by permission module and supports translated searches', () => {
        const picker = scope.run(() =>
            useAccessPicker({ options, grouped: true }, ref([3])),
        )!;
        expect(picker.groups.value.map((group) => group.key)).toEqual([
            'items',
            'roles',
        ]);
        picker.search.value = 'ПРЕДМЕТИ';
        expect(picker.groups.value[0]?.items.map((item) => item.id)).toEqual([
            1, 2, 3,
        ]);
        picker.search.value = 'редагування';
        expect(picker.groups.value[0]?.items.map((item) => item.id)).toEqual([
            2,
        ]);
        picker.search.value = 'does-not-exist';
        expect(picker.groups.value).toEqual([]);
    });

    it('keeps ungrouped options as one flat list', () => {
        const picker = scope.run(() => useAccessPicker({ options }, ref([])))!;
        expect(picker.groups.value).toHaveLength(1);
        expect(picker.groups.value[0]?.key).toBe('');
        picker.search.value = 'roles';
        expect(picker.groups.value[0]?.items.map((item) => item.id)).toEqual([
            4,
        ]);
    });

    it('selects only visible assignable options and preserves invisible and protected grants', () => {
        const chosen = ref([2, 3, 4]);
        const picker = scope.run(() =>
            useAccessPicker({ options, grouped: true }, chosen),
        )!;
        picker.search.value = 'items.view';
        picker.toggleGroup('items');
        expect(chosen.value).toEqual([2, 3, 4, 1]);
        expect(picker.groups.value[0]?.allSelected).toBe(true);
        picker.toggleGroup('items');
        expect(chosen.value).toEqual([2, 3, 4]);
    });

    it('refuses changes to protected and unknown options and prevents duplicates', () => {
        const chosen = ref([3]);
        const picker = scope.run(() =>
            useAccessPicker({ options, grouped: true }, chosen),
        )!;
        picker.toggle(3, false);
        picker.toggle(99, true);
        picker.toggle(1, true);
        picker.toggle(1, true);
        expect(chosen.value).toEqual([3, 1]);
        picker.toggle(1, false);
        expect(chosen.value).toEqual([3]);
    });

    it('blocks individual and group changes when disabled', () => {
        const chosen = ref([1]);
        const props = reactive({ options, grouped: true, disabled: true });
        const picker = scope.run(() => useAccessPicker(props, chosen))!;
        picker.toggle(1, false);
        picker.toggleGroup('items');
        expect(chosen.value).toEqual([1]);
        props.disabled = false;
        picker.toggleGroup('items');
        expect(chosen.value).toEqual([1, 2]);
    });

    it('expands collapsed groups when the search changes', async () => {
        const picker = scope.run(() =>
            useAccessPicker({ options, grouped: true }, ref([])),
        )!;
        picker.setOpen('items', false);
        expect(picker.isOpen('items')).toBe(false);
        picker.search.value = 'items';
        await nextTick();
        expect(picker.isOpen('items')).toBe(true);
    });
});
