import { placementQuantityError } from '@/lib/placementQuantity';
import { selectSchemaField } from '@/components/forms/selectSchemaField';
import type { DraftRow } from '@/types/containers';
import type { PlacementDestination } from '@/types/items';
import type { SchemaValue } from '@/types/form-schema';

type DestinationOption = {
    value: number;
    label: string;
    icon: string;
    disabled: boolean;
};

export type QuickPlacementData = {
    item: Omit<DraftRow, 'card'>;
    destinations: DestinationOption[];
};

export type QuickPlacementForm = {
    destination: PlacementDestination;
    destination_id: number | null;
    quantity: string;
    serial_number_id: number | null;
    bundle_instance_id: number | null;
};

export function emptyQuickPlacement(
    destination: PlacementDestination,
): QuickPlacementForm {
    return {
        destination,
        destination_id: null,
        quantity: '1',
        serial_number_id: null,
        bundle_instance_id: null,
    };
}

function record(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

function numericId(value: unknown): value is number {
    return (
        typeof value === 'number' && Number.isSafeInteger(value) && value > 0
    );
}

export function placementId(value: SchemaValue): number | null {
    if (typeof value !== 'number' && typeof value !== 'string') return null;
    const id = Number(value);
    return numericId(id) ? id : null;
}

/** Only accept the expected item and a complete, usable options response. */
export function placementData(
    response: unknown,
    itemId: number,
): QuickPlacementData | null {
    if (!record(response) || !record(response.data)) return null;
    const { item, destinations } = response.data;
    if (
        !record(item) ||
        item.id !== itemId ||
        typeof item.name !== 'string' ||
        typeof item.available !== 'string' ||
        !/^\d+(?:\.\d{1,4})?$/.test(item.available) ||
        !Number.isFinite(Number(item.available)) ||
        typeof item.fractional !== 'boolean' ||
        typeof item.serialized !== 'boolean' ||
        typeof item.tracked !== 'boolean' ||
        typeof item.eligible !== 'boolean' ||
        !(item.unit === null || typeof item.unit === 'string') ||
        !(
            item.blockedReason == null || typeof item.blockedReason === 'string'
        ) ||
        !Array.isArray(item.choices) ||
        !item.choices.every(
            (choice) =>
                record(choice) &&
                numericId(choice.id) &&
                typeof choice.label === 'string',
        ) ||
        !Array.isArray(destinations) ||
        !destinations.every(
            (option) =>
                record(option) &&
                numericId(option.value) &&
                typeof option.label === 'string' &&
                typeof option.icon === 'string' &&
                typeof option.disabled === 'boolean',
        )
    ) {
        return null;
    }
    return response.data as QuickPlacementData;
}

export function placementSelector(
    key: string,
    label: string,
    options: DestinationOption[],
    fallback: string,
) {
    return selectSchemaField(key, label, options, {
        searchable: true,
        optionAvatarFallback: fallback,
        optionAvatars: options.map(({ value, icon }) => ({ value, icon })),
    });
}

export function placementIdentityRequired(
    item: QuickPlacementData['item'],
): boolean {
    return item.serialized || item.tracked;
}

export function placementQuantityValid(
    item: QuickPlacementData['item'],
    quantity: string,
): boolean {
    return (
        !placementQuantityError(item, quantity) &&
        (!placementIdentityRequired(item) || Number(quantity) === 1)
    );
}

export function validQuickPlacement(
    data: QuickPlacementData,
    form: QuickPlacementForm,
): boolean {
    const { item, destinations } = data;
    return (
        item.eligible &&
        destinations.some(
            (option) =>
                option.value === form.destination_id && !option.disabled,
        ) &&
        placementQuantityValid(item, form.quantity) &&
        (!placementIdentityRequired(item) ||
            item.choices.some(
                (choice) =>
                    choice.id ===
                    (item.tracked
                        ? form.bundle_instance_id
                        : form.serial_number_id),
            ))
    );
}
