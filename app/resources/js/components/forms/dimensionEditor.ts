import {
    dimensionAxes,
    type DimensionKey,
    type DimensionValue,
} from '@/types/measurements';

export type DimensionConstraints = {
    min?: number;
    max?: number;
    precision?: number;
    units: string[];
};

type Translate = (
    key: string,
    replacements?: Record<string, string | number>,
) => string;

/** Keep invalid text as text; only an intentionally empty input means null. */
export function updateDimension(
    current: DimensionValue | null,
    key: DimensionKey,
    input: string | number,
    defaultUnit: string,
): DimensionValue {
    const value = String(input);
    return {
        ...(current ?? {
            width: null,
            length: null,
            height: null,
            unit: defaultUnit,
        }),
        [key]:
            key === 'unit'
                ? value
                : value === ''
                  ? null
                  : value.replace(',', '.'),
    };
}

export function validateDimension(
    value: DimensionValue | null,
    constraints: DimensionConstraints,
    translate: Translate,
): Partial<Record<DimensionKey, string>> {
    const errors: Partial<Record<DimensionKey, string>> = {};
    if (!value) return errors;
    for (const axis of dimensionAxes) {
        const raw = value[axis];
        if (raw === null || raw === '') continue;
        if (!/^\+?(?:\d+(?:\.\d+)?|\.\d+)$/.test(raw)) {
            errors[axis] = translate('measurements.invalid_number');
            continue;
        }
        if (
            constraints.precision !== undefined &&
            (raw.split('.')[1]?.length ?? 0) > constraints.precision
        ) {
            errors[axis] = translate('measurements.invalid_precision', {
                precision: constraints.precision,
            });
            continue;
        }
        const number = Number(raw);
        if (!Number.isFinite(number) || number <= 0) {
            errors[axis] = translate('measurements.invalid_number');
        } else if (constraints.min !== undefined && number < constraints.min) {
            errors[axis] = translate('measurements.invalid_min', {
                min: constraints.min,
            });
        } else if (constraints.max !== undefined && number > constraints.max) {
            errors[axis] = translate('measurements.invalid_max', {
                max: constraints.max,
            });
        }
    }
    if (
        dimensionAxes.some(
            (axis) => value[axis] !== null && value[axis] !== '',
        ) &&
        !constraints.units.includes(value.unit)
    ) {
        errors.unit = translate('measurements.invalid_unit');
    }
    return errors;
}
