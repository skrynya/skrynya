import { expect, it } from 'vite-plus/test';
import {
    manualAttributeCandidates,
    withManualAttributeFields,
} from '@/components/items/itemManualAttributes';
import { visibleSchema } from '@/components/forms/schemaFormState';
import type { SchemaField, FormSchema } from '@/types/form-schema';
import type { ItemRow } from '@/types/items';

const field = (key: string, id: number): SchemaField => ({
    key,
    component: 'input',
    label: key,
    order: 1,
    group: 'attributes',
    required: false,
    readOnly: false,
    disabled: false,
    translatable: false,
    placeholder: null,
    description: null,
    options: [],
    props: { attributeId: id },
});
const fields = [
    field('attribute__colour', 1),
    field('attribute__weight', 2),
    field('attribute__quantity', 3),
];
const record = {
    edit: {
        attribute__weight: 4,
        attribute__quantity: 0,
        attribute__colour: null,
    },
    manualAttributeIds: [2],
} as unknown as ItemRow;
it('offers all unfilled authorized attributes and preserves manually assigned fields in the edit schema', () => {
    expect(manualAttributeCandidates(fields, record).map((f) => f.key)).toEqual(
        ['attribute__colour'],
    );
    const automatic: FormSchema = {
        version: 1,
        mode: 'edit',
        fields: [
            {
                ...fields[1]!,
                props: { visibleWhenAny: { category_ids: [90] } },
            },
        ],
    };
    expect(visibleSchema(automatic, record.edit!)?.fields).toHaveLength(0);
    const merged = withManualAttributeFields(automatic, fields, record);
    expect(
        visibleSchema(merged, record.edit!)?.fields.map((f) => f.key),
    ).toEqual(['attribute__weight']);
    expect(merged?.fields).toHaveLength(1);
});
