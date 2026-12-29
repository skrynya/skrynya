import type { EquipmentSection, EquipmentShelf } from '@/types/equipment';
import { known } from '@/components/spatial/sceneGeometry';

export const EPSILON = 0.001;
export const sum = (values: number[]) =>
    values.reduce((total, value) => total + value, 0);
export const exceeds = (value: number, limit: number) =>
    value > limit + EPSILON;

export type ShelfCell = {
    shelf: EquipmentShelf;
    width: number;
    height: number;
    depth: number;
    board: number;
    schematic: boolean;
};
type Tier = { cells: ShelfCell[]; width: number; height: number };
type SectionGeometry = {
    section: EquipmentSection;
    width: number;
    depth: number;
    height: number;
    tiers: Tier[];
    schematic: boolean;
};
export function sectionGeometry(
    section: EquipmentSection,
    fallbackWidth: number,
    fallbackHeight: number,
    fallbackDepth: number,
    board: number,
): SectionGeometry {
    const width =
        section.dimension.width ??
        Math.max(
            ...section.shelves.map((s) => s.dimension.width ?? 0),
            fallbackWidth,
        );
    const depth = section.dimension.depth ?? fallbackDepth;
    const height = section.dimension.height ?? fallbackHeight;
    const shelves = [...section.shelves].sort((a, b) => a.order - b.order);
    const tiers: Tier[] = [];
    for (const shelf of shelves) {
        const cell: ShelfCell = {
            shelf,
            width: shelf.dimension.width ?? width,
            depth: shelf.dimension.depth ?? depth,
            height:
                shelf.dimension.height ??
                Math.max(1, height / Math.max(1, shelves.length) - board),
            board: shelf.thickness ?? board,
            schematic:
                !known(shelf.dimension.width) ||
                !known(shelf.dimension.height) ||
                !known(shelf.dimension.depth),
        };
        let tier = tiers.at(-1);
        // Unequal-width shelves may share a row when their actual widths fit;
        // each row advances by its tallest cell, not a neighboring section's height.
        if (!tier || tier.width + cell.width > width + 0.001) {
            tier = { cells: [], width: 0, height: 0 };
            tiers.push(tier);
        }
        tier.cells.push(cell);
        tier.width += cell.width;
        tier.height = Math.max(tier.height, cell.height + cell.board);
    }
    const usedHeight = tiers.reduce((sum, tier) => sum + tier.height, 0);
    return {
        section,
        width,
        depth,
        height: section.dimension.height ?? Math.max(height, usedHeight),
        tiers,
        schematic:
            !known(section.dimension.width) ||
            !known(section.dimension.height) ||
            !known(section.dimension.depth),
    };
}

/** A staggered cabinet stores each side as a section with its maximum shelf
 * width. Those envelopes may overlap, but the corresponding actual shelves
 * form full-width rows. Infer rows only from matching, measured shelf levels;
 * independently spaced columns and unknown geometry must not be realigned. */
export function staggeredTiers(
    sections: SectionGeometry[],
    outerWidth: number,
): Tier[] | null {
    // If the section envelopes fit, the fixed-column interpretation is valid.
    if (
        sections.length < 2 ||
        !exceeds(sum(sections.map((s) => s.width)), outerWidth)
    )
        return null;
    const columns = sections.map((s) => s.tiers.flatMap((t) => t.cells));
    const count = columns[0].length;
    if (
        count < 2 ||
        columns.some(
            (cells) =>
                cells.length !== count ||
                cells.some(
                    (c) =>
                        !known(c.shelf.dimension.width) ||
                        !known(c.shelf.dimension.height),
                ),
        )
    )
        return null;
    if (!columns.some((cells) => new Set(cells.map((c) => c.width)).size > 1))
        return null;
    const rows: Tier[] = [];
    for (let index = 0; index < count; index++) {
        const cells = columns.map((column) => column[index]);
        if (
            cells.some(
                (c) =>
                    c.shelf.order !== cells[0].shelf.order ||
                    Math.abs(c.height - cells[0].height) > EPSILON,
            )
        )
            return null;
        const width = sum(cells.map((c) => c.width));
        if (exceeds(width, outerWidth)) return null;
        rows.push({
            cells,
            width,
            height: Math.max(...cells.map((c) => c.height + c.board)),
        });
    }
    return rows;
}

/** Legacy measurements may describe the shelf pitch rather than clear height.
 * Only infer pitch when board thickness was unspecified and all measured
 * compartment heights fit but adding board thickness would not. */
export function usesNominalHeights(tiers: Tier[], available: number): boolean {
    return (
        exceeds(sum(tiers.map((t) => t.height)), available) &&
        !exceeds(
            sum(tiers.map((t) => Math.max(...t.cells.map((c) => c.height)))),
            available,
        ) &&
        tiers.every((t) =>
            t.cells.every(
                (c) =>
                    !known(c.shelf.thickness) &&
                    known(c.shelf.dimension.height),
            ),
        )
    );
}

export function tierPitch(tier: Tier, nominal: boolean): number {
    return nominal ? Math.max(...tier.cells.map((c) => c.height)) : tier.height;
}
