import type { BundleDetail } from '@/types/items';

export type BundleOperation = 'assemble' | 'disassemble';
type BundleMovementPayload =
    | { quantity: string }
    | { quantity: 1; serial_ids: number[] }
    | { quantity: 1; instance_id: number };

export function bundleMovementPayload(
    bundle: BundleDetail,
    operation: BundleOperation,
    allowed: boolean,
    quantity: string,
    assignedSerials: Record<number, number[]>,
    instanceId: number | null,
): BundleMovementPayload | null {
    const limit =
        operation === 'assemble'
            ? bundle.assemble_limit
            : bundle.disassemble_limit;
    if (!allowed || bundle.mode !== 'physical' || limit < 1) return null;

    if (!bundle.tracked) {
        const count = Number(quantity);
        return Number.isInteger(count) && count >= 1 && count <= limit
            ? { quantity }
            : null;
    }

    if (operation === 'disassemble') {
        return instanceId !== null &&
            bundle.instances.some(
                (instance) => instance.id === instanceId && !instance.placed,
            )
            ? { quantity: 1, instance_id: instanceId }
            : null;
    }

    const serials: number[] = [];
    for (const component of bundle.components.filter(
        (component) => component.serialized,
    )) {
        const selected = assignedSerials[component.item_id] ?? [];
        if (selected.length !== Number(component.quantity)) return null;
        serials.push(...selected);
    }

    return new Set(serials).size === serials.length
        ? { quantity: 1, serial_ids: serials }
        : null;
}
