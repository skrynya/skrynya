export type ImageSize = { width: number; height: number };
export type CropRect = ImageSize & { x: number; y: number };
export type CropSelection = { zoom: number; x: number; y: number };
export type ImageCropCopy = {
    title: string;
    description: string;
    zoom: string;
    reset: string;
    apply: string;
    cancel: string;
    recrop: string;
    viewport: string;
    square: string;
    banner: string;
};

export const BANNER_ASPECT_RATIO = 2560 / 440;
export const MAX_CROP_ZOOM = 3;
export const initialCrop = (): CropSelection => ({ zoom: 1, x: 0.5, y: 0.5 });

export function cropAspectLabel(
    aspect: number,
    copy: Pick<ImageCropCopy, 'square' | 'banner'>,
): string {
    if (aspect === 1) return copy.square;
    if (Math.abs(aspect - BANNER_ASPECT_RATIO) < 0.001) return copy.banner;
    return aspect.toFixed(2) + ':1';
}

const clamp = (value: number, min: number, max: number) =>
    Math.min(max, Math.max(min, value));

export function cropRect(
    size: ImageSize,
    aspect: number,
    selection: CropSelection,
): CropRect {
    if (
        !Number.isFinite(aspect) ||
        aspect <= 0 ||
        size.width <= 0 ||
        size.height <= 0
    ) {
        throw new Error('Invalid crop dimensions');
    }
    const zoom = clamp(selection.zoom, 1, MAX_CROP_ZOOM);
    const width = Math.min(size.width, size.height * aspect) / zoom;
    const height = width / aspect;
    return {
        width,
        height,
        x: clamp(
            selection.x * size.width - width / 2,
            0,
            Math.max(0, size.width - width),
        ),
        y: clamp(
            selection.y * size.height - height / 2,
            0,
            Math.max(0, size.height - height),
        ),
    };
}

export function clampSelection(
    size: ImageSize,
    aspect: number,
    selection: CropSelection,
): CropSelection {
    const rect = cropRect(size, aspect, selection);
    return {
        zoom: clamp(selection.zoom, 1, MAX_CROP_ZOOM),
        x: (rect.x + rect.width / 2) / size.width,
        y: (rect.y + rect.height / 2) / size.height,
    };
}

// Drag the image inside a fixed viewport. Fractions make this work at any viewport size.
export function panCrop(
    size: ImageSize,
    aspect: number,
    selection: CropSelection,
    dx: number,
    dy: number,
): CropSelection {
    const rect = cropRect(size, aspect, selection);
    return clampSelection(size, aspect, {
        zoom: selection.zoom,
        x: (rect.x + rect.width / 2 - dx * rect.width) / size.width,
        y: (rect.y + rect.height / 2 - dy * rect.height) / size.height,
    });
}

export function outputSize(aspect: number, limit: number): ImageSize {
    const longest = Math.max(1, Math.floor(limit));
    return aspect >= 1
        ? { width: longest, height: Math.max(1, Math.round(longest / aspect)) }
        : { width: Math.max(1, Math.round(longest * aspect)), height: longest };
}

export function drawCrop(
    canvas: HTMLCanvasElement,
    image: ImageBitmap,
    rect: CropRect,
    output: ImageSize,
): void {
    if (canvas.width !== output.width) canvas.width = output.width;
    if (canvas.height !== output.height) canvas.height = output.height;
    const context = canvas.getContext('2d');
    if (!context) throw new Error('Canvas unavailable');
    context.clearRect(0, 0, output.width, output.height);
    context.imageSmoothingEnabled = true;
    context.imageSmoothingQuality = 'high';
    context.drawImage(
        image,
        rect.x,
        rect.y,
        rect.width,
        rect.height,
        0,
        0,
        output.width,
        output.height,
    );
}

export function encodeCrop(
    image: ImageBitmap,
    rect: CropRect,
    dimension: number,
    maxBytes: number,
    preserveSize = false,
): string {
    const canvas = document.createElement('canvas');
    const aspect = rect.width / rect.height;
    const cap = preserveSize
        ? Math.min(
              dimension,
              Math.max(1, Math.floor(Math.max(rect.width, rect.height))),
          )
        : dimension;
    for (const fraction of [1, 0.75, 0.5, 0.25]) {
        drawCrop(canvas, image, rect, outputSize(aspect, cap * fraction));
        for (const quality of [0.86, 0.7]) {
            const result = canvas.toDataURL('image/webp', quality);
            const [header, encoded] = result.split(',');
            if (
                header !== 'data:image/webp;base64' &&
                header !== 'data:image/png;base64'
            )
                continue;
            if (!encoded) continue;
            const bytes =
                (encoded.length / 4) * 3 -
                (encoded.endsWith('==') ? 2 : encoded.endsWith('=') ? 1 : 0);
            if (bytes > 0 && bytes <= maxBytes) return result;
        }
    }
    throw new Error('Image exceeds encoded size limit');
}
