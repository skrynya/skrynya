import type {
    FormSchema,
    SchemaField,
    SchemaValue,
    SchemaValues,
} from '@/types/form-schema';

/** Exclude a specific choice without mutating the shared create/edit schema. */
export function excludeSchemaOption(
    schema: FormSchema | null,
    fieldKey: string,
    value: string | number | null,
): FormSchema | null {
    if (!schema || value === null) return schema;
    return {
        ...schema,
        fields: schema.fields.map((field) =>
            field.key === fieldKey
                ? {
                      ...field,
                      options: field.options.filter(
                          (option) => String(option.value) !== String(value),
                      ),
                  }
                : field,
        ),
    };
}

type Availability = {
    field: string;
    byValue: Record<string, unknown>;
    emptyPlaceholder?: string;
    unavailablePlaceholder?: string;
    invalidDescription?: string;
};

function availability(field: SchemaField): Availability | null {
    if (Array.isArray(field.props)) return null;
    const rule = field.props.optionAvailability;
    if (
        !rule ||
        typeof rule !== 'object' ||
        !('field' in rule) ||
        typeof rule.field !== 'string' ||
        !('byValue' in rule) ||
        typeof rule.byValue !== 'object' ||
        !rule.byValue ||
        Array.isArray(rule.byValue)
    )
        return null;
    return {
        field: rule.field,
        byValue: rule.byValue as Record<string, unknown>,
        emptyPlaceholder:
            'emptyPlaceholder' in rule &&
            typeof rule.emptyPlaceholder === 'string'
                ? rule.emptyPlaceholder
                : undefined,
        unavailablePlaceholder:
            'unavailablePlaceholder' in rule &&
            typeof rule.unavailablePlaceholder === 'string'
                ? rule.unavailablePlaceholder
                : undefined,
        invalidDescription:
            'invalidDescription' in rule &&
            typeof rule.invalidDescription === 'string'
                ? rule.invalidDescription
                : undefined,
    };
}

function selection(value: SchemaValue | undefined): Set<string> {
    return new Set(
        (Array.isArray(value) ? value : [value])
            .filter(
                (entry): entry is string | number =>
                    (typeof entry === 'string' && entry !== '') ||
                    typeof entry === 'number',
            )
            .map(String),
    );
}

function allowed(rule: Availability, values: SchemaValues): Set<string> {
    const result = new Set<string>();
    for (const key of selection(values[rule.field])) {
        const entries = Object.hasOwn(rule.byValue, key)
            ? rule.byValue[key]
            : null;
        if (Array.isArray(entries))
            for (const id of entries) result.add(String(id));
    }
    return result;
}

/** Selected legacy values remain visible until the dependency is actually edited. */
export function resolveDependentOptions(
    field: SchemaField,
    values: SchemaValues,
): SchemaField {
    const rule = availability(field);
    if (!rule) return field;
    const allowedIds = allowed(rule, values);
    const selected = selection(values[field.key]);
    const options = field.options.flatMap((option) => {
        if (allowedIds.has(String(option.value))) return [option];
        return selected.has(String(option.value))
            ? [{ ...option, disabled: true }]
            : [];
    });
    const hasAvailable = options.some((option) => !option.disabled);
    const incompatible = [...selected].some((id) => !allowedIds.has(id));
    return {
        ...field,
        options,
        placeholder: hasAvailable
            ? field.placeholder
            : ((selection(values[rule.field]).size
                  ? rule.unavailablePlaceholder
                  : rule.emptyPlaceholder) ?? field.placeholder),
        description: incompatible
            ? (rule.invalidDescription ?? field.description)
            : field.description,
        props: {
            ...(Array.isArray(field.props) ? {} : field.props),
            disableEmptyOptions: true,
        },
    };
}

/** Reset only incompatible selected values when the dependency selection changes. */
export function resetUnavailableSelection(
    field: SchemaField,
    before: SchemaValues,
    after: SchemaValues,
    changedKey: string,
): boolean {
    const rule = availability(field);
    if (!rule || field.disabled || field.readOnly || rule.field !== changedKey)
        return false;
    const old = selection(before[changedKey]);
    const next = selection(after[changedKey]);
    if (old.size === next.size && [...old].every((id) => next.has(id)))
        return false;
    const selected = selection(after[field.key]);
    const available = allowed(rule, after);
    return [...selected].some((id) => !available.has(id));
}
