import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ContainerModal from '@/components/containers/ContainerModal.vue';
import type {
    ContainerContext,
    ContainerRow,
    DraftLine,
} from '@/types/containers';
import type { FormSchema, SchemaField } from '@/types/form-schema';
import { excludeSchemaOption } from '@/components/forms/schemaOptionAvailability';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@/components/forms/SchemaFormDialog.vue', async () => {
    const { defineComponent, h } = await import('vue');
    return {
        default: defineComponent({
            props: [
                'schema',
                'url',
                'method',
                'title',
                'initialValues',
                'extraPayload',
            ],
            setup: (props) => () =>
                h('div', { 'data-dialog': 'schema' }, JSON.stringify(props)),
        }),
    };
});
vi.mock('@/components/forms/DeleteConfirmationDialog.vue', async () => {
    const { defineComponent, h } = await import('vue');
    return {
        default: defineComponent({
            props: ['url', 'name'],
            setup: (props) => () =>
                h('div', { 'data-dialog': 'delete' }, JSON.stringify(props)),
        }),
    };
});

const parent: SchemaField = {
    key: 'parent',
    component: 'select',
    label: 'Parent',
    order: 1,
    required: false,
    readOnly: false,
    disabled: false,
    translatable: false,
    group: 'general',
    placeholder: null,
    description: null,
    props: {},
    options: [
        { value: 'container:42', label: 'SELF', disabled: false },
        { value: 'container:43', label: 'ANOTHER', disabled: false },
        { value: 'room:42', label: 'ROOM', disabled: false },
    ],
};
const edit: FormSchema = { version: 1, mode: 'edit', fields: [parent] };
const context: ContainerContext = {
    organization: { id: 7, name: 'Org' },
    canCreate: true,
    canEdit: true,
    canDelete: true,
    canViewItems: true,
    canManageContents: true,
    formSchemas: { create: { ...edit, mode: 'create' }, edit },
    initialValues: { friendly_name: 'New box' },
    translationFields: [],
    deleteDialog: {
        titleKey: 'delete',
        descriptionKey: 'description',
        noticeKeys: [],
        icon: 'box',
        confirmLabelKey: 'confirm',
        cancelLabelKey: 'cancel',
        passwordLabelKey: null,
    },
    logoCopy: { choose: 'choose', remove: 'remove', invalid: 'invalid' },
};
const row: ContainerRow = {
    id: 42,
    name: 'Box',
    code: 'BOX-42',
    type: null,
    icon: 'box',
    color: null,
    image: null,
    imageHeader: null,
    dimension: null,
    isActive: true,
    itemsCount: 0,
    childrenCount: 0,
    href: '/container/box/BOX-42',
    edit: { friendly_name: 'Existing' },
};
const render = (
    options: {
        context?: ContainerContext;
        row?: ContainerRow;
        removing?: boolean;
        draftLines?: DraftLine[];
    } = {},
) =>
    renderToString(
        createSSRApp({
            render: () =>
                h(ContainerModal, { open: true, context, ...options }),
        }),
    );

it('excludes only the existing container from edit choices and preserves create options', async () => {
    const editing = await render({ row });
    expect(editing).toContain('container.edit_title');
    expect(editing).toContain('/containers/7/42');
    expect(editing).toContain('patch');
    expect(editing).toContain('Existing');
    expect(editing).not.toContain('SELF');
    expect(editing).toContain('ANOTHER');
    expect(editing).toContain('ROOM');
    const creating = await render();
    expect(creating).toContain('container.create_title');
    expect(creating).toContain('New box');
    expect(creating).toContain('SELF');
    expect(parent.options).toHaveLength(3);
});

it('posts the selected draft to the draft endpoint and applies delete permissions', async () => {
    const draft = await render({
        draftLines: [
            {
                item_id: 12,
                quantity: '1',
                serial_ids: [],
                bundle_instance_ids: [],
            },
        ],
    });
    expect(draft).toContain('container.create_from_draft');
    expect(draft).toContain('/containers/7/draft');
    expect(draft).toContain('contents');
    expect(draft).toContain('item_id');
    const removal = await render({ row, removing: true });
    expect(removal).toContain('data-dialog="delete"');
    expect(removal).toContain('/containers/7/42');
    expect(
        await render({
            row,
            removing: true,
            context: { ...context, canDelete: false },
        }),
    ).not.toContain('data-dialog');
    expect(
        await render({ row, context: { ...context, canEdit: false } }),
    ).not.toContain('data-dialog');
    expect(
        await render({ context: { ...context, canCreate: false } }),
    ).not.toContain('data-dialog');
});

it('supports both numeric and string choice IDs for categories without mutating other fields', () => {
    const category: SchemaField = {
        ...parent,
        key: 'parent_id',
        options: [
            { value: '42', label: 'Self', disabled: false },
            { value: 43, label: 'Another', disabled: false },
        ],
    };
    const schema: FormSchema = { ...edit, fields: [category, parent] };
    const result = excludeSchemaOption(schema, 'parent_id', 42);
    expect(result?.fields[0]?.options.map(({ value }) => value)).toEqual([43]);
    expect(result?.fields[1]).toBe(parent);
    expect(category.options).toHaveLength(2);
    expect(excludeSchemaOption(schema, 'parent_id', null)).toBe(schema);
    expect(excludeSchemaOption(null, 'parent_id', 42)).toBeNull();
});
