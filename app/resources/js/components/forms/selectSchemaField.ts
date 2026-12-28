import type { SchemaField } from '@/types/form-schema';

export function selectSchemaField(
    key: string,
    label: string,
    options: SchemaField['options'],
    props: Record<string, unknown> = {},
): SchemaField {
    return {
        key,
        label,
        options,
        component: 'select',
        order: 0,
        required: true,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'general',
        placeholder: null,
        description: null,
        props,
    };
}
