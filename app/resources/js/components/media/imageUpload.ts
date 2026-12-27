import { encodeCrop } from './imageCrop';

const MAX_SOURCE_BYTES = 10 * 1024 * 1024;
const MAX_PIXELS = 40_000_000;
export const IMAGE_ACCEPT = 'image/png,image/jpeg,image/webp';

export async function decodeUploadImage(file: File): Promise<ImageBitmap> {
    if (
        !IMAGE_ACCEPT.split(',').includes(file.type) ||
        file.size > MAX_SOURCE_BYTES
    )
        throw new Error('Unsupported image');
    const bitmap = await createImageBitmap(file);
    if (
        !bitmap.width ||
        !bitmap.height ||
        bitmap.width * bitmap.height > MAX_PIXELS
    ) {
        bitmap.close();
        throw new Error('Invalid image dimensions');
    }
    return bitmap;
}

export function encodeFullImage(
    bitmap: ImageBitmap,
    maxDimension = 512,
    maxBytes = 128 * 1024,
): string {
    return encodeCrop(
        bitmap,
        { x: 0, y: 0, width: bitmap.width, height: bitmap.height },
        maxDimension,
        maxBytes,
        true,
    );
}

export async function normalizeUploadImages(
    files: File[],
    maxDimension = 512,
    maxBytes = 128 * 1024,
): Promise<string[]> {
    const images: string[] = [];
    // Process sequentially so multiple decoded large photos cannot saturate memory.
    for (const file of files) {
        const bitmap = await decodeUploadImage(file);
        try {
            images.push(encodeFullImage(bitmap, maxDimension, maxBytes));
        } finally {
            bitmap.close();
        }
    }
    return images;
}
