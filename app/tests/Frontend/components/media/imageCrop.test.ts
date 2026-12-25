import { describe, expect, it, vi } from 'vite-plus/test';
import {
    BANNER_ASPECT_RATIO,
    clampSelection,
    cropRect,
    encodeCrop,
    initialCrop,
    outputSize,
    panCrop,
} from '@/components/media/imageCrop';

describe('image crop geometry', () => {
    it('centers square crops correctly for portrait and landscape images', () => {
        expect(
            cropRect({ width: 1200, height: 800 }, 1, initialCrop()),
        ).toEqual({ x: 200, y: 0, width: 800, height: 800 });
        expect(
            cropRect({ width: 800, height: 1200 }, 1, initialCrop()),
        ).toEqual({ x: 0, y: 200, width: 800, height: 800 });
    });

    it('uses the original wide header ratio and matches the storage limit', () => {
        const crop = cropRect(
            { width: 2560, height: 1440 },
            BANNER_ASPECT_RATIO,
            initialCrop(),
        );
        expect(crop.width).toBe(2560);
        expect(crop.height).toBeCloseTo(440);
        expect(crop.y).toBeCloseTo(500);
        expect(outputSize(BANNER_ASPECT_RATIO, 1600)).toEqual({
            width: 1600,
            height: 275,
        });
        expect(outputSize(1, 512)).toEqual({ width: 512, height: 512 });
    });

    it('clamps zoom and drag at image boundaries without exposing empty space', () => {
        const size = { width: 1200, height: 800 };
        const zoomed = clampSelection(size, 1, { x: 1, y: 0, zoom: 99 });
        expect(zoomed.zoom).toBe(3);
        const right = cropRect(size, 1, zoomed);
        expect(right.x + right.width).toBeCloseTo(size.width);
        expect(right.y).toBeCloseTo(0);
        const bounded = cropRect(size, 1, panCrop(size, 1, zoomed, 100, -100));
        expect(bounded.x).toBeCloseTo(0);
        expect(bounded.y + bounded.height).toBeCloseTo(size.height);
        const resetZoom = cropRect(
            size,
            1,
            clampSelection(size, 1, { ...zoomed, zoom: 0 }),
        );
        expect(resetZoom.width).toBe(800);
        expect(resetZoom.y).toBe(0);
    });

    it('maps drag distance relative to the crop viewport rather than the screen', () => {
        const size = { width: 1200, height: 1000 };
        const initial = { x: 0.5, y: 0.5, zoom: 2 };
        const before = cropRect(size, 1, initial);
        const after = cropRect(size, 1, panCrop(size, 1, initial, 0.1, -0.2));
        expect(after.x).toBeCloseTo(before.x - 50);
        expect(after.y).toBeCloseTo(before.y + 100);
        expect(after.width).toBe(before.width);
    });

    it('encodes just the selected rectangle and keeps reducing size to obey the byte limit', () => {
        const drawImage = vi.fn();
        const clearRect = vi.fn();
        const canvas = {
            width: 0,
            height: 0,
            getContext: () => ({ drawImage, clearRect }),
            toDataURL: vi
                .fn()
                .mockReturnValueOnce('data:image/webp;base64,AAAAAA==')
                .mockReturnValueOnce('data:image/webp;base64,AAAAAA==')
                .mockReturnValue('data:image/webp;base64,AA=='),
        };
        vi.stubGlobal('document', { createElement: () => canvas });
        try {
            const bitmap = { width: 1200, height: 800 } as ImageBitmap;
            const rect = cropRect(bitmap, 1, initialCrop());
            expect(encodeCrop(bitmap, rect, 512, 1)).toBe(
                'data:image/webp;base64,AA==',
            );
            expect(drawImage).toHaveBeenNthCalledWith(
                1,
                bitmap,
                200,
                0,
                800,
                800,
                0,
                0,
                512,
                512,
            );
            expect(drawImage).toHaveBeenNthCalledWith(
                2,
                bitmap,
                200,
                0,
                800,
                800,
                0,
                0,
                384,
                384,
            );
            expect(clearRect).toHaveBeenCalled();
        } finally {
            vi.unstubAllGlobals();
        }
    });
});
