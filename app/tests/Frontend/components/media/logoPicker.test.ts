import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import LogoPicker from '@/components/LogoPicker.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

describe('image picker labels', () => {
    it('renders the localized remove label, not the handler source', async () => {
        const app = createSSRApp({
            render: () =>
                h(LogoPicker, {
                    id: 'floor-image',
                    choose: 'Обрати зображення',
                    remove: 'Видалити фото',
                    invalid: 'Некоректне зображення',
                    hint: 'PNG, JPEG або WebP',
                    previewLabel: 'Фото поверху',
                    modelValue: 'keep',
                    currentPreview: '/floors/1/2/media/image',
                }),
        });
        const html = await renderToString(app);
        expect(html).toContain('aria-label="Видалити фото"');
        expect(html).toContain('grid-cols-[auto_minmax(0,1fr)]');
        expect(html).toContain('object-contain');
        expect(html).toContain('aria-label="Обрати зображення"');
        expect(html).toContain('@min-[16rem]:hidden');
        expect(html).not.toContain('function remove');
        expect(html).toContain('/floors/1/2/media/image');
    });
    it('shows covers at their own aspect ratio with full-width preview and compact actions', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(LogoPicker, {
                        id: 'floor-cover',
                        choose: 'Choose image',
                        remove: 'Remove image',
                        invalid: 'Invalid image',
                        hint: 'Cover image',
                        previewLabel: 'Cover',
                        wide: true,
                        cropAspectRatio: 5.8,
                        modelValue: 'keep',
                        currentPreview: '/cover.webp',
                    }),
            }),
        );
        expect(html).toContain('grid-cols-1');
        expect(html).toContain('aspect-ratio:5.8');
        expect(html).toContain('object-cover');
        expect(html).toContain('aria-label="Remove image"');
        expect(html).toContain('col-span-full');
    });
});
