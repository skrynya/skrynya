import { expect, it, vi } from 'vite-plus/test';
import {
    normalizeUploadImages,
    decodeUploadImage,
} from '@/components/media/imageUpload';

const file = { type: 'image/png', size: 100 } as File;

it('normalizes each selected image in order without retaining decoded bitmaps', async () => {
    const first = { width: 800, height: 400, close: vi.fn() };
    const second = { width: 400, height: 800, close: vi.fn() };
    const decode = vi
        .fn()
        .mockResolvedValueOnce(first)
        .mockImplementationOnce(async () => {
            expect(first.close).toHaveBeenCalledOnce();
            return second;
        });
    const drawImage = vi.fn();
    const canvas = {
        width: 0,
        height: 0,
        getContext: () => ({ drawImage, clearRect: vi.fn() }),
        toDataURL: vi.fn().mockReturnValue('data:image/webp;base64,AA=='),
    };
    vi.stubGlobal('createImageBitmap', decode);
    vi.stubGlobal('document', { createElement: () => canvas });
    try {
        expect(await normalizeUploadImages([file, file])).toHaveLength(2);
        expect(second.close).toHaveBeenCalledOnce();
        expect(drawImage.mock.calls[0]?.slice(-2)).toEqual([512, 256]);
        expect(drawImage.mock.calls[1]?.slice(-2)).toEqual([256, 512]);
    } finally {
        vi.unstubAllGlobals();
    }
});

it('rejects unsupported images and closes oversized decoded bitmaps', async () => {
    const bitmap = { width: 9000, height: 9000, close: vi.fn() };
    const decode = vi.fn().mockResolvedValue(bitmap);
    vi.stubGlobal('createImageBitmap', decode);
    try {
        await expect(
            decodeUploadImage({ type: 'text/plain', size: 10 } as File),
        ).rejects.toThrow();
        expect(decode).not.toHaveBeenCalled();
        await expect(decodeUploadImage(file)).rejects.toThrow();
        expect(bitmap.close).toHaveBeenCalledOnce();
    } finally {
        vi.unstubAllGlobals();
    }
});
