import { expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import MultiImagePicker from '@/components/media/MultiImagePicker.vue';
import ImageViewerDialog from '@/components/media/ImageViewerDialog.vue';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));
vi.mock('@/components/ui/dialog', () => {
    const wrapper = {
        setup:
            (_: unknown, { slots }: { slots: { default?: () => unknown } }) =>
            () =>
                h('div', slots.default?.() as never),
    };
    return {
        Dialog: wrapper,
        DialogContent: wrapper,
        DialogTitle: wrapper,
        DialogDescription: wrapper,
    };
});

it('renders a native multiple file picker with removable previews', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(MultiImagePicker, {
                    id: 'gallery-images',
                    modelValue: [
                        'data:image/webp;base64,AA==',
                        'data:image/webp;base64,AB==',
                    ],
                    choose: 'Choose photos',
                    remove: 'Remove',
                    invalid: 'Invalid',
                    limitMessage: 'Limit reached',
                    maxFiles: 4,
                }),
        }),
    );
    expect(html).toContain('multiple');
    expect(html).toContain('aria-label="Remove 1"');
    expect(html).toContain('aria-label="Remove 2"');
    expect(html).toContain('data:image/webp;base64,AB==');
});

it('shows the selected private photo, position and navigation in the viewer', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(ImageViewerDialog, {
                    modelValue: 'second',
                    images: [
                        { key: 'first', url: '/photos/first' },
                        { key: 'second', url: '/photos/second' },
                    ],
                    title: 'Camera',
                }),
        }),
    );
    expect(html).toContain('src="/photos/second"');
    expect(html).not.toContain('src="/photos/first"');
    expect(html).toContain('2 / 2');
    expect(html).toContain('item.previous_photo');
    expect(html).toContain('item.next_photo');
});
