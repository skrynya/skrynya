import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h, ref } from 'vue';
import { renderToString } from 'vue/server-renderer';
import SchemaMultiSelectField from '@/components/forms/SchemaMultiSelectField.vue';
import {
    useSchemaMultiSelect,
    type MultiSelectValue,
} from '@/components/forms/useSchemaMultiSelect';
import type { SchemaField } from '@/types/form-schema';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { translations: {} } }),
}));

function field(): SchemaField {
    return {
        key: 'category_ids',
        component: 'multi-select',
        label: 'Categories',
        order: 0,
        required: false,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'scope',
        placeholder: null,
        description: null,
        props: {
            optionAvatarFallback: 'folder',
            optionAvatars: [
                {
                    value: 1,
                    icon: 'wrench',
                    color: '#123456',
                    foregroundColor: '#abcdef',
                },
                { value: '2', image: '/category-photo.webp' },
            ],
        },
        options: [
            { value: 1, label: 'Tools', disabled: false },
            { value: 2, label: 'Books', disabled: false },
            { value: 3, label: 'Archived', disabled: true },
        ],
    };
}

describe('schema multi-select', () => {
    it('normalizes ID equality, preserves unknown values, and retains schema order', () => {
        const value = ref<MultiSelectValue[]>(['2', 99]);
        const select = useSchemaMultiSelect(field(), value);
        expect(select.selected.value.map((option) => option.label)).toEqual([
            'Books',
        ]);
        select.toggle(1);
        expect(value.value).toEqual(['2', 99, 1]);
        expect(select.selected.value.map((option) => option.label)).toEqual([
            'Tools',
            'Books',
        ]);
        select.toggle(2);
        expect(value.value).toEqual([99, 1]);
    });

    it('excludes selected options from choices and restores them on removal', () => {
        const value = ref<MultiSelectValue[]>(['2']);
        const select = useSchemaMultiSelect(field(), value);
        expect(select.choices.value.map(({ value }) => value)).toEqual([1, 3]);
        select.toggle(1);
        expect(select.choices.value.map(({ value }) => value)).toEqual([3]);
        select.toggle(2);
        expect(select.choices.value.map(({ value }) => value)).toEqual([2, 3]);
        select.search.value = 'Tools';
        expect(select.choices.value).toEqual([]);
        select.toggle(1);
        expect(select.choices.value.map(({ value }) => value)).toEqual([1]);
    });

    it('filters labels without losing selection or avatar metadata', () => {
        const value = ref<MultiSelectValue[]>(['1']);
        const select = useSchemaMultiSelect(field(), value);
        select.search.value = ' BOOK ';
        expect(select.choices.value).toEqual([
            {
                value: 2,
                label: 'Books',
                disabled: false,
                image: '/category-photo.webp',
                icon: undefined,
                flag: undefined,
                color: undefined,
                foregroundColor: undefined,
                selected: false,
            },
        ]);
        expect(select.selected.value[0]).toMatchObject({
            value: 1,
            icon: 'wrench',
            color: '#123456',
            foregroundColor: '#abcdef',
            selected: true,
        });
        expect(select.fallback.value).toBe('folder');
    });

    it('reacts to disabled state and refreshed options', () => {
        const schema = ref(field());
        const value = ref<MultiSelectValue[]>([1]);
        const disabled = ref(true);
        const select = useSchemaMultiSelect(schema, value, disabled);
        select.toggle(1);
        expect(value.value).toEqual([1]);
        disabled.value = false;
        select.toggle(2);
        expect(value.value).toEqual([1, 2]);
        schema.value = {
            ...schema.value,
            props: [],
            options: [{ value: 2, label: 'Books renamed', disabled: false }],
        };
        expect(select.selected.value.map((option) => option.label)).toEqual([
            'Books renamed',
        ]);
        expect(select.fallback.value).toBeNull();
        expect(value.value).toEqual([1, 2]);
    });

    it('renders selected chips including photos and accessible remove controls', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(SchemaMultiSelectField, {
                        id: 'categories',
                        field: field(),
                        modelValue: [1, 2],
                        disabled: true,
                    }),
            }),
        );
        expect(html).toContain(
            'aria-label="custom_attribute.remove_option: Tools"',
        );
        expect(html).toContain(
            'aria-label="custom_attribute.remove_option: Books"',
        );
        expect(html).toContain('/category-photo.webp');
        expect(html).toContain('id="categories"');
        expect(html).toContain('common_ui.choose');
        expect(html).not.toContain('Archived');
    });
});
