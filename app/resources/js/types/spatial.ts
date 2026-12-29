export type SpatialDimensions = {
    width: number | null;
    height: number | null;
    depth: number | null;
};
export type QuarterTurn = 0 | 90 | 180 | 270;
export type SpatialPose = {
    x: number | null;
    z: number | null;
    yaw: QuarterTurn | null;
    pitch: QuarterTurn;
    yMm: number;
    generation: string | null;
    revision: string | null;
};
export type SpatialObject = {
    key: string;
    kind: 'item' | 'container' | 'equipment';
    name: string;
    quantity: string;
    serial: string | null;
    bundleInstanceId?: number | null;
    dimension: SpatialDimensions;
    pose: SpatialPose | null;
    editable: boolean;
    included: boolean;
    removable?: boolean;
    image: string | null;
    href: string;
};
export type Size = { width: number; height: number; depth: number };
export type Point = { x: number; y: number; z: number };
export type SceneBox = Size &
    Point & {
        key: string;
        kind: 'wall' | 'surface' | 'object' | 'boundary';
        label: string;
        schematic?: boolean;
        /** A continuous rear panel on the positive-Z side of a scene. */
        rearPanel?: boolean;
        /** Base of an isolated surface, below all its contents. */
        floorboard?: boolean;
        image?: string | null;
        color?: string;
        object?: SpatialObject;
        surfaceKey?: string;
    };
export type SpatialWalls = Partial<
    Record<'left' | 'right' | 'top', { enabled: boolean; color: string | null }>
>;
export type FootprintVertex = { x: number; z: number };
export type SpatialFootprint = FootprintVertex[];
export type SpatialSurface = Size &
    Point & {
        key: string;
        label: string;
        objects: SpatialObject[];
        schematic: boolean;
        walls?: SpatialWalls;
        board?: number;
        footprint?: SpatialFootprint | null;
    };
export type SpatialScene = {
    boxes: SceneBox[];
    surfaces: SpatialSurface[];
    schematic: boolean;
    overflow: boolean;
};
export type SpatialView = 'front' | 'top' | '3d';
