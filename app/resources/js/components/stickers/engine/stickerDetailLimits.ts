import type { PrintContext } from './printLayoutTypes';
import type { DetailedContents, PrintableEntity } from './types';

type Limits = { containers: number; items: number };
type LimitPair = readonly [
    withOtherSection: number,
    withoutOtherSection: number,
];
interface SectionLimits {
    containers: LimitPair;
    items: LimitPair;
}

const LIMITS = {
    small: {
        full: { containers: [3, 3], items: [3, 3] },
        middle: { containers: [2, 2], items: [2, 2] },
    },
    thermal: {
        full: { containers: [4, 6], items: [5, 8] },
        middle: { containers: [2, 3], items: [3, 4] },
    },
    large: {
        full: { containers: [8, 12], items: [10, 16] },
        middle: { containers: [4, 6], items: [4, 8] },
    },
    medium: {
        full: { containers: [4, 6], items: [4, 7] },
        middle: { containers: [2, 3], items: [2, 4] },
    },
} satisfies Record<string, Record<'full' | 'middle', SectionLimits>>;

export function resolveDetailLimits(
    item: PrintableEntity,
    ctx: PrintContext,
    detailed: DetailedContents,
): Limits {
    const size = ctx.isSmall
        ? 'small'
        : ctx.isThermal
          ? 'thermal'
          : ctx.isLarge
            ? 'large'
            : 'medium';
    const limits = LIMITS[size][ctx.isFull ? 'full' : 'middle'];
    return {
        containers: limits.containers[detailed.items.length > 0 ? 0 : 1],
        items:
            item.type === 'container'
                ? detailed.items.length
                : limits.items[detailed.containers.length > 0 ? 0 : 1],
    };
}
