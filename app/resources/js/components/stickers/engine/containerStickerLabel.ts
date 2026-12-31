import { usePage } from '@inertiajs/vue3';
import { __, getCurrentLocale } from '@/composables/useTranslation';

interface ContainerTypeLabel {
    id?: string | number;
    code?: string;
    name?: string;
    translated_name?: string;
    translations?: Record<string, { name?: string }>;
}

interface ContainerLabelFields {
    container_type_name?: unknown;
    container_type?: string | ContainerTypeLabel | null;
    container_type_id?: string | number | null;
}

export interface StickerLabelSource extends ContainerLabelFields {
    type?: string;
    entity?: unknown;
}

function nonEmptyLabel(value: unknown): string | undefined {
    return typeof value === 'string' && value.trim() !== ''
        ? value.trim()
        : undefined;
}

function resolveRegisteredContainerType(
    code: string | undefined,
    id: ContainerLabelFields['container_type_id'],
): string | undefined {
    try {
        const page = usePage();
        const types =
            (page?.props?.container_types as
                | ContainerTypeLabel[]
                | undefined) ||
            (page?.props?.availableContainerTypes as
                | ContainerTypeLabel[]
                | undefined) ||
            [];
        if (!types.length) return undefined;

        const locale = (page?.props?.locale as string) || getCurrentLocale();
        const matched = types.find(
            (type) =>
                (code && type.code?.toLowerCase() === code) ||
                (id && String(type.id) === String(id)),
        );
        if (!matched) return undefined;

        return (
            matched.translated_name ||
            matched.translations?.[locale]?.name ||
            (locale === 'uk' && matched.translations?.uk?.name) ||
            matched.name ||
            undefined
        );
    } catch {
        // A standalone print renderer can run without Inertia page context.
        return undefined;
    }
}

function fallbackContainerType(code: string | undefined): string | undefined {
    const locale = getCurrentLocale();
    if (code === 'box') return locale === 'uk' ? 'Коробка' : 'Box';
    if (code === 'package') return locale === 'uk' ? 'Пакунок' : 'Package';
    if (!code) return undefined;

    const key = `container_type.${code}`;
    const translated = __(key);
    return translated && translated !== key
        ? translated
        : code.charAt(0).toUpperCase() + code.slice(1);
}

/** Prefer the label supplied by the API, then the registry, then legacy code fallbacks. */
export function resolveContainerStickerLabel(
    item: StickerLabelSource,
): string | undefined {
    const entity = (item.entity ?? item) as ContainerLabelFields;
    const explicitName = nonEmptyLabel(
        entity?.container_type_name ?? item.container_type_name,
    );
    if (explicitName) return explicitName;

    const rawType = entity?.container_type ?? item.container_type;
    if (rawType && typeof rawType === 'object') {
        const name = nonEmptyLabel(rawType.translated_name || rawType.name);
        if (name) return name;
    }

    const code =
        typeof rawType === 'string'
            ? rawType.toLowerCase()
            : typeof rawType?.code === 'string'
              ? rawType.code.toLowerCase()
              : undefined;

    return (
        resolveRegisteredContainerType(code, entity?.container_type_id) ??
        fallbackContainerType(code)
    );
}
