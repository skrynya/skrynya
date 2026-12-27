import type { FormSchema, SchemaField, SchemaValue } from '@/types/form-schema';
import type { ItemRow } from '@/types/items';

export function manualAttributeId(field: SchemaField): number | null {
    if (
        Array.isArray(field.props) ||
        typeof field.props.attributeId !== 'number'
    )
        return null;
    return field.props.attributeId;
}

export function hasAttributeValue(value: SchemaValue | undefined): boolean {
    return (
        value != null &&
        value !== '' &&
        !(Array.isArray(value) && value.length === 0)
    );
}

export function manualAttributeCandidates(
    fields: SchemaField[],
    row: ItemRow,
): SchemaField[] {
    if (!row.edit) return [];
    return fields.filter(
        (field) =>
            manualAttributeId(field) !== null &&
            !field.disabled &&
            !field.readOnly &&
            !hasAttributeValue(row.edit?.[field.key]) &&
            (!['select', 'multi-select'].includes(field.component) ||
                field.options.some((option) => !option.disabled)),
    );
}

export function withManualAttributeFields(
    schema: FormSchema | null,
    fields: SchemaField[],
    row: ItemRow | null,
): FormSchema | null {
    if (!schema || !row?.manualAttributeIds?.length) return schema;
    const assigned = fields.filter((field) =>
        row.manualAttributeIds?.includes(manualAttributeId(field) ?? -1),
    );
    const keys = new Set(assigned.map((field) => field.key));
    return {
        ...schema,
        fields: [
            ...schema.fields.filter((field) => !keys.has(field.key)),
            ...assigned,
        ].sort((a, b) => a.order - b.order),
    };
}
