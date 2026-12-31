import type {
    EntityInformationEntry,
    EntityInformationFieldData,
} from '@/types/entity-pages';
import type { ItemRow } from '@/types/items';

type Translate = (key: string) => string;

export function itemInformationFields(
    record: ItemRow,
    translate: Translate,
): EntityInformationEntry[] {
    const fields: (Omit<EntityInformationFieldData, 'label'> & {
        key: string;
    })[] = [
        {
            key: 'item.quantity',
            icon: 'boxes',
            value: record.quantity + (record.unit ? ' ' + record.unit : ''),
        },
        {
            key: 'item.type',
            value: record.itemType,
            icon: 'layers',
        },
        {
            key: 'item.brand',
            value: record.brand,
            icon: 'award',
            avatar: record.brandAvatar,
        },
        {
            key: 'item.country',
            icon: 'globe',
            value: record.country,
            flag: record.countryFlag,
        },
        {
            key: 'item.ean',
            value: record.ean,
            icon: 'barcode',
        },
        {
            key: 'item.batch_number',
            icon: 'hash',
            value: record.batchNumber,
        },
        {
            key: 'item.expires_at',
            value: record.expiresAt,
            icon: 'calendar-clock',
        },
        {
            key: 'item.categories',
            icon: 'folder',
            value: record.categoryNames.join(', '),
        },
        {
            key: 'item.tags',
            icon: 'tag',
            value: record.tagNames.join(', '),
        },
    ];
    return fields
        .filter((field) => field.value != null && field.value !== '')
        .map((field) => ({ ...field, label: translate(field.key) }));
}

function attributeValue(value: unknown, translate: Translate): string {
    if (value === true) return translate('item.yes');
    if (value === false) return translate('item.no');
    if (Array.isArray(value)) return value.join(', ');
    if (value && typeof value === 'object')
        return Object.entries(value)
            .map(([key, part]) => key + ': ' + part)
            .join(' · ');
    return typeof value === 'string' ||
        typeof value === 'number' ||
        typeof value === 'bigint'
        ? String(value)
        : '';
}

export function itemAttributeInformationFields(
    attributes: ItemRow['attributes'],
    translate: Translate,
): EntityInformationEntry[] {
    return attributes.map((attribute) => ({
        key: attribute.code,
        label: attribute.name,
        icon: attribute.icon,
        value:
            attribute.displayValue ??
            attributeValue(attribute.value, translate),
        flag: attribute.flag,
        options: attribute.displayOptions,
    }));
}
