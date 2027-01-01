import type {
    FormSchema,
    SchemaField,
    SchemaValue,
    SchemaValues,
} from '@/types/form-schema';

export type BulkTagsMode = 'append' | 'replace';

export type BulkOperations = {
    organizationId: number;
    url: string;
    canEdit: boolean;
    canDelete: boolean;
    schema: FormSchema | null;
    fields: string[];
};

export function bulkFields(config: BulkOperations): SchemaField[] {
    if (!config.canEdit) return [];
    return (config.schema?.fields ?? [])
        .filter(
            (field) =>
                config.fields.includes(field.key) &&
                !field.readOnly &&
                !field.disabled,
        )
        .map((field) => {
            const props = Array.isArray(field.props) ? {} : { ...field.props };
            // Without knowing every selected record's category, the server
            // validates availability per item. Never infer it from an empty form.
            delete props.optionAvailability;
            return { ...field, props };
        });
}

export function bulkDefault(field: SchemaField): SchemaValue {
    if (field.component === 'multi-select') return [];
    if (field.component === 'switch') return false;
    return null;
}

export function bulkSelection(
    ids: number[],
    page: number[],
    limit = 100,
): number[] {
    const current = new Set(ids);
    if (page.every((id) => current.has(id))) {
        return ids.filter((id) => !page.includes(id));
    }
    for (const id of page) {
        if (current.size >= limit) break;
        current.add(id);
    }
    return [...current];
}

export function bulkClearsValue(
    field: SchemaField,
    changes: SchemaValues,
    tagsMode: BulkTagsMode,
): boolean {
    const value = changes[field.key];
    return (
        field.key in changes &&
        (field.key !== 'tag_ids' || tagsMode === 'replace') &&
        !field.required &&
        (value === null || (Array.isArray(value) && value.length === 0))
    );
}
