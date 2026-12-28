import type { ChoiceOption } from '@/types/form-schema';

export function emptyChoiceOption(): ChoiceOption {
    return {
        value: '',
        icon: null,
        color: null,
        foreground_color: null,
        translations: {},
    };
}

export function validOptionValue(
    rows: readonly ChoiceOption[],
    value: string,
    except: number | null = null,
): boolean {
    const trimmed = value.trim();
    return (
        !!trimmed &&
        trimmed.length <= 255 &&
        !rows.some(
            (row, index) => index !== except && row.value.trim() === trimmed,
        )
    );
}

export function validOptionColor(color: string | null | undefined): boolean {
    return !color || /^#[0-9a-fA-F]{6}$/.test(color);
}

export function putChoiceOption(
    rows: readonly ChoiceOption[],
    option: ChoiceOption,
    index: number | null = null,
): ChoiceOption[] | null {
    if (
        !validOptionValue(rows, option.value, index) ||
        !validOptionColor(option.color) ||
        !validOptionColor(option.foreground_color)
    )
        return null;
    if (index === null && rows.length >= 200) return null;
    if (index !== null && !rows[index]) return null;
    const next = {
        ...option,
        value: option.value.trim(),
        translations:
            index === null
                ? { ...option.translations }
                : { ...rows[index]!.translations },
    };
    return index === null
        ? [...rows, next]
        : rows.map((row, i) => (i === index ? next : row));
}
