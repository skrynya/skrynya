export type SpatialCamera = { angle: number; elevation: number };
export const DEFAULT_CAMERA: SpatialCamera = { angle: 35, elevation: 30 };

export function rotateCamera(
    camera: SpatialCamera,
    angleDelta: number,
    elevationDelta: number,
): SpatialCamera {
    return {
        angle: (((camera.angle + angleDelta) % 360) + 360) % 360,
        elevation: Math.max(0, Math.min(75, camera.elevation + elevationDelta)),
    };
}

export type OrbitGesture = {
    pointer: number;
    x: number;
    y: number;
    camera: SpatialCamera;
    target?: string;
    moved: boolean;
};

/** A click selects an object; a drag orbits around it without selecting it. */
export function orbitCamera(
    gesture: OrbitGesture,
    x: number,
    y: number,
): SpatialCamera | null {
    const dx = x - gesture.x,
        dy = y - gesture.y;
    if (!gesture.moved && Math.hypot(dx, dy) < 4) return null;
    gesture.moved = true;
    return rotateCamera(gesture.camera, dx * 0.55, -dy * 0.35);
}
