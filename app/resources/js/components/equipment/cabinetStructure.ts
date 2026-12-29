import type { EquipmentScene } from '@/types/equipment';
import type { SceneBox, SpatialSurface } from '@/types/spatial';
import { known } from '@/components/spatial/sceneGeometry';
import {
    EPSILON,
    exceeds,
    sectionGeometry,
    staggeredTiers,
    sum,
    tierPitch,
    usesNominalHeights,
    type ShelfCell,
} from './cabinetTiers';

export function cabinetStructure(input: EquipmentScene) {
    const board =
        input.thickness ??
        input.sections.find((s) => known(s.thickness))?.thickness ??
        18;
    const innerWidth = Math.max(1, (input.dimension.width ?? 800) - 2 * board);
    const innerHeight = Math.max(
        1,
        (input.dimension.height ?? 1800) - 2 * board,
    );
    const innerDepth = input.dimension.depth ?? 500;
    const knownWidths = sum(
        input.sections.map(
            (s) =>
                s.dimension.width ??
                Math.max(0, ...s.shelves.map((sh) => sh.dimension.width ?? 0)),
        ),
    );
    const unknownCount = input.sections.filter(
        (s) =>
            !known(s.dimension.width) &&
            !s.shelves.some((sh) => known(sh.dimension.width)),
    ).length;
    const fallbackWidth = Math.max(
        1,
        (innerWidth -
            knownWidths -
            Math.max(0, input.sections.length - 1) * board) /
            Math.max(1, unknownCount),
    );
    const sections = input.sections.map((s) =>
        sectionGeometry(
            s,
            s.dimension.width ??
                (s.shelves.some((sh) => known(sh.dimension.width))
                    ? 1
                    : fallbackWidth),
            innerHeight,
            innerDepth,
            s.thickness ?? board,
        ),
    );
    const totalWidth = sum(sections.map((s) => s.width));
    const outerWidth =
        input.dimension.width ??
        Math.max(800, totalWidth + (sections.length + 1) * board);
    const outerHeight =
        input.dimension.height ??
        Math.max(1800, ...sections.map((s) => s.height + 2 * board));
    const availableWidth = Math.max(1, outerWidth - 2 * board);
    const dividerWidth = sum(
        sections.slice(1).map((s) => s.section.thickness ?? board),
    );
    const availableHeight = Math.max(1, outerHeight - 2 * board);
    const boxes: SceneBox[] = [];
    const surfaces: SpatialSurface[] = [];
    let overflow = false;
    let schematic =
        !known(input.dimension.width) ||
        !known(input.dimension.height) ||
        !known(input.dimension.depth);
    const wall = (
        key: string,
        x: number,
        y: number,
        z: number,
        width: number,
        height: number,
        depth: number,
        rearPanel = false,
    ) =>
        boxes.push({
            key,
            label: '',
            kind: 'wall',
            x,
            y,
            z,
            width,
            height,
            depth,
            schematic,
            color: input.wallColor ?? undefined,
            ...(rearPanel ? { rearPanel: true } : {}),
        });
    wall('left', 0, 0, 0, board, outerHeight, innerDepth);
    wall('right', outerWidth - board, 0, 0, board, outerHeight, innerDepth);
    wall('bottom', board, 0, 0, availableWidth, board, innerDepth);
    wall(
        'top',
        board,
        outerHeight - board,
        0,
        availableWidth,
        board,
        innerDepth,
    );

    // The back panel closes the rear of the nominal cabinet envelope.
    // Keep measured shelf depths and stored placement coordinates unchanged.
    if (input.hasBackWall !== false) {
        const thickness = Math.min(board, innerDepth);
        wall(
            'back',
            board,
            board,
            innerDepth - thickness,
            availableWidth,
            availableHeight,
            thickness,
            true,
        );
    }

    const addCell = (cell: ShelfCell, x: number, surfaceY: number) => {
        boxes.push({
            key: 'board:' + cell.shelf.id,
            kind: 'surface',
            label: cell.shelf.name,
            x,
            y: surfaceY - cell.board,
            z: 0,
            width: cell.width,
            height: cell.board,
            depth: cell.depth,
            schematic: cell.schematic,
        });
        surfaces.push({
            key: 'shelf:' + cell.shelf.id,
            label: cell.shelf.name,
            x,
            y: surfaceY,
            z: 0,
            width: cell.width,
            height: cell.height,
            depth: cell.depth,
            objects: cell.shelf.objects,
            schematic: cell.schematic,
            walls: cell.shelf.walls,
            board: cell.board,
        });
        schematic ||= cell.schematic;
        overflow ||=
            exceeds(x + cell.width, outerWidth) ||
            exceeds(surfaceY + cell.height, outerHeight) ||
            surfaceY - cell.board < -EPSILON ||
            exceeds(cell.depth, innerDepth);
    };

    const topDown = input.order === 'top_to_bottom';
    const rows = known(input.dimension.width)
        ? staggeredTiers(sections, outerWidth)
        : null;
    if (rows) {
        // Some imported dimensions consume the whole nominal cabinet width;
        // never add artificial gaps or a second full-height divider to them.
        const nominalWidth = rows.some((t) =>
            exceeds(t.width + dividerWidth, availableWidth),
        );
        const nominalHeight = usesNominalHeights(rows, availableHeight);
        let y = topDown ? outerHeight - board : board;
        for (const [index, row] of rows.entries()) {
            const pitch = tierPitch(row, nominalHeight);
            if (topDown) y -= pitch;
            let x = nominalWidth
                ? Math.max(0, Math.min(board, outerWidth - row.width))
                : board;
            for (const [column, cell] of row.cells.entries()) {
                const surfaceY = nominalHeight ? y : y + cell.board;
                addCell(cell, x, surfaceY);
                x += cell.width;
                if (column < row.cells.length - 1) {
                    const divider =
                        sections[column + 1].section.thickness ?? board;
                    wall(
                        `divider:row:${index}:${column}`,
                        nominalWidth ? x - divider / 2 : x,
                        surfaceY,
                        0,
                        divider,
                        cell.height,
                        Math.max(cell.depth, row.cells[column + 1].depth),
                    );
                    if (!nominalWidth) x += divider;
                }
            }
            if (!topDown) y += pitch;
        }
        // Retain section-major navigation order even though geometry is row-major.
        const order = new Map(
            sections
                .flatMap((s) =>
                    s.tiers.flatMap((t) =>
                        t.cells.map((c) => 'shelf:' + c.shelf.id),
                    ),
                )
                .map((key, index) => [key, index]),
        );
        surfaces.sort(
            (a, b) => (order.get(a.key) ?? 0) - (order.get(b.key) ?? 0),
        );
    } else {
        // Fixed columns may already include their divider thickness in the stored width.
        const nominalWidth =
            exceeds(totalWidth + dividerWidth, availableWidth) &&
            !exceeds(totalWidth, outerWidth);
        let x = nominalWidth
            ? Math.max(0, Math.min(board, (outerWidth - totalWidth) / 2))
            : board;
        for (const [index, section] of sections.entries()) {
            schematic ||= section.schematic;
            // A section height equal to the outside carcass height is a nominal
            // envelope, not another carcass that needs top and bottom boards.
            const height = !exceeds(section.height, outerHeight)
                ? Math.min(section.height, availableHeight)
                : section.height;
            const nominalHeight = usesNominalHeights(section.tiers, height);
            if (index > 0) {
                const divider = section.section.thickness ?? board;
                wall(
                    'divider:' + section.section.id,
                    nominalWidth ? x - divider : x,
                    board,
                    0,
                    divider,
                    height,
                    section.depth,
                );
                if (!nominalWidth) x += divider;
            }
            let y = topDown ? board + height : board;
            for (const tier of section.tiers) {
                const pitch = tierPitch(tier, nominalHeight);
                if (topDown) y -= pitch;
                let localX = x;
                for (const cell of tier.cells) {
                    addCell(cell, localX, nominalHeight ? y : y + cell.board);
                    localX += cell.width;
                }
                if (!topDown) y += pitch;
                overflow ||=
                    exceeds(tier.width, section.width) ||
                    tier.cells.some((c) => exceeds(c.depth, section.depth));
            }
            const used = sum(
                section.tiers.map((t) => tierPitch(t, nominalHeight)),
            );
            overflow ||=
                exceeds(used, height) ||
                exceeds(section.height, outerHeight) ||
                exceeds(section.depth, innerDepth);
            x += section.width;
        }
        overflow ||= exceeds(x + (nominalWidth ? 0 : board), outerWidth);
    }
    return {
        boxes,
        surfaces,
        schematic,
        overflow,
        board,
        outerWidth,
        outerHeight,
        innerDepth,
    };
}
