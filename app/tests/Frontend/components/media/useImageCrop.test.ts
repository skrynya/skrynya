import { afterEach, describe, expect, it, vi } from 'vite-plus/test';
import { effectScope, nextTick, ref, shallowRef } from 'vue';
import {
    cropAspectLabel,
    BANNER_ASPECT_RATIO,
    MAX_CROP_ZOOM,
    cropRect,
} from '@/components/media/imageCrop';
import { useImageCrop } from '@/components/media/useImageCrop';
import type { CropSelection } from '@/components/media/imageCrop';

const bitmap = { width: 1200, height: 1000 } as ImageBitmap;
function setup(initialValue?: CropSelection) {
    const scope = effectScope();
    const source = shallowRef(bitmap);
    const aspectRatio = ref(1);
    const initial = ref(initialValue);
    const crop = scope.run(() =>
        useImageCrop({ source, aspectRatio, initial }),
    )!;
    return { scope, source, aspectRatio, initial, crop };
}

afterEach(() => vi.unstubAllGlobals());

describe('image crop interaction', () => {
    it('clamps zoom, keeps the current center, and resets to the original framing', () => {
        const { scope, crop } = setup({ zoom: 2, x: 0.6, y: 0.6 });
        try {
            crop.setZoom(100);
            expect(crop.selection.value.zoom).toBe(MAX_CROP_ZOOM);
            expect(crop.selection.value.x).toBeCloseTo(0.6);
            crop.setZoom(Number.NaN);
            expect(crop.selection.value.zoom).toBe(MAX_CROP_ZOOM);
            crop.reset();
            expect(crop.selection.value).toEqual({ zoom: 1, x: 0.5, y: 0.5 });
        } finally {
            scope.stop();
        }
    });

    it('drags relative to the initial viewport and ignores other pointers and movement after cancellation', () => {
        const { scope, crop } = setup({ zoom: 2, x: 0.5, y: 0.5 });
        const target = {
            getBoundingClientRect: vi.fn(() => ({ width: 200, height: 100 })),
            setPointerCapture: vi.fn(),
        };
        const pointer = (pointerId: number, clientX: number, clientY: number) =>
            ({
                pointerId,
                clientX,
                clientY,
                isPrimary: true,
                button: 0,
                currentTarget: target,
            }) as unknown as PointerEvent;
        try {
            const start = cropRect(bitmap, 1, crop.selection.value);
            crop.startDrag(pointer(1, 0, 0));
            crop.moveDrag(pointer(2, 20, -20));
            expect(cropRect(bitmap, 1, crop.selection.value)).toEqual(start);
            crop.moveDrag(pointer(1, 20, -20));
            crop.moveDrag(pointer(1, 40, -30));
            const end = cropRect(bitmap, 1, crop.selection.value);
            expect(end.x).toBeCloseTo(start.x - 100);
            expect(end.y).toBeCloseTo(start.y + 150);
            expect(target.getBoundingClientRect).toHaveBeenCalledTimes(1);
            crop.stopDrag(pointer(1, 40, -30));
            crop.moveDrag(pointer(1, 80, -50));
            expect(cropRect(bitmap, 1, crop.selection.value)).toEqual(end);
        } finally {
            scope.stop();
        }
    });

    it('supports keyboard panning and refreshes framing when a different source/aspect is selected', async () => {
        const { scope, crop, aspectRatio, initial } = setup({
            zoom: 2,
            x: 0.5,
            y: 0.5,
        });
        try {
            const preventDefault = vi.fn();
            const before = cropRect(bitmap, 1, crop.selection.value);
            crop.keyboard({
                key: 'ArrowRight',
                shiftKey: true,
                preventDefault,
            } as unknown as KeyboardEvent);
            expect(preventDefault).toHaveBeenCalledOnce();
            expect(cropRect(bitmap, 1, crop.selection.value).x).toBeCloseTo(
                before.x + 50,
            );
            aspectRatio.value = BANNER_ASPECT_RATIO;
            initial.value = { zoom: 1, x: 0.5, y: 0.5 };
            await nextTick();
            expect(crop.selection.value.zoom).toBe(1);
            expect(crop.imagePreview.value.width).toBe(640);
            expect(
                cropAspectLabel(BANNER_ASPECT_RATIO, {
                    square: 'Square',
                    banner: 'Cover',
                }),
            ).toBe('Cover');
            expect(
                cropAspectLabel(1, { square: 'Square', banner: 'Cover' }),
            ).toBe('Square');
            expect(
                cropAspectLabel(1.5, { square: 'Square', banner: 'Cover' }),
            ).toBe('1.50:1');
        } finally {
            scope.stop();
        }
    });

    it('coalesces preview rendering per animation frame and cancels pending drawing on disposal', async () => {
        const { scope, crop } = setup();
        const frames = new Map<number, FrameRequestCallback>();
        let id = 0;
        const drawImage = vi.fn();
        vi.stubGlobal(
            'requestAnimationFrame',
            (callback: FrameRequestCallback) => {
                frames.set(++id, callback);
                return id;
            },
        );
        vi.stubGlobal('cancelAnimationFrame', (frame: number) =>
            frames.delete(frame),
        );
        try {
            crop.canvas.value = {
                width: 0,
                height: 0,
                getContext: () => ({ drawImage, clearRect: vi.fn() }),
            } as unknown as HTMLCanvasElement;
            await nextTick();
            expect(frames.size).toBe(1);
            crop.setZoom(2);
            await nextTick();
            crop.setZoom(3);
            await nextTick();
            expect(frames.size).toBe(1);
            expect(drawImage).not.toHaveBeenCalled();
            const [frameId, callback] = [...frames.entries()][0]!;
            frames.delete(frameId);
            callback(0);
            expect(drawImage).toHaveBeenCalledOnce();
            expect(drawImage.mock.calls[0]![3]).toBeCloseTo(1000 / 3);
            crop.setZoom(2);
            await nextTick();
            expect(frames.size).toBe(1);
        } finally {
            scope.stop();
        }
        expect(frames.size).toBe(0);
    });
});
