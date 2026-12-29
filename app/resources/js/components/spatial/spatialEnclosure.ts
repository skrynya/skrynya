import type {
    SceneBox,
    SpatialPose,
    SpatialScene,
    SpatialSurface,
} from '@/types/spatial';
import { objectExceedsSurface, placeObjects } from './sceneGeometry';

/** Nominal open-top enclosure. Wall strokes represent the bounds, not a measured thickness. */
export function spatialEnclosure(
    surface: SpatialSurface,
    overrides: Record<string, SpatialPose> = {},
): SpatialScene {
    const { x, y, z, width, height, depth, key, label } = surface;
    const line = Math.min(width, height, depth) / 100;
    const boundary = (
        side: string,
        geometry: Pick<
            SceneBox,
            'x' | 'y' | 'z' | 'width' | 'height' | 'depth'
        >,
    ): SceneBox => ({
        ...geometry,
        key: key + ':boundary:' + side,
        label,
        kind: 'boundary',
    });
    const objects = placeObjects(surface, overrides).map((box) =>
        box.object?.kind === 'container'
            ? { ...box, color: '#d6c3a7' }
            : box.object?.kind === 'equipment'
              ? { ...box, color: '#a0aebb' }
              : box,
    );
    return {
        surfaces: [surface],
        boxes: surface.footprint
            ? objects
            : [
                  {
                      ...boundary('base', {
                          x,
                          y,
                          z,
                          width,
                          height: line,
                          depth,
                      }),
                      kind: 'surface',
                      floorboard: true,
                  },
                  boundary('left', { x, y, z, width: line, height, depth }),
                  boundary('right', {
                      x: x + width - line,
                      y,
                      z,
                      width: line,
                      height,
                      depth,
                  }),
                  boundary('front', { x, y, z, width, height, depth: line }),
                  boundary('back', {
                      x,
                      y,
                      z: z + depth - line,
                      width,
                      height,
                      depth: line,
                  }),
                  ...objects,
              ],
        schematic: surface.schematic || objects.some((box) => box.schematic),
        overflow: objects.some((box) => objectExceedsSurface(box, surface)),
    };
}
