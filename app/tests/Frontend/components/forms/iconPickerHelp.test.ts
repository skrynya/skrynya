import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import IconPicker from '@/components/IconPicker.vue';
import type { IconPickerCopy } from '@/types/icon-picker';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { iconChoices: ['house'] } }),
}));

const labels: IconPickerCopy = {
    choose: 'Choose icon',
    search: 'Search icons',
    empty: 'No icons',
    clear: 'Clear',
    custom: 'Custom icon',
    sources: 'Icon libraries',
    default_library: 'Lucide is the default',
    hint: 'Use a prefixed identifier',
    help: 'Icon help',
};

function renderPicker(disabled = false) {
    return renderToString(
        createSSRApp({
            render: () =>
                h(IconPicker, { labels, modelValue: 'house', disabled }),
        }),
    );
}

describe('icon picker help', () => {
    it('renders a separate help trigger, with details hidden by default', async () => {
        const html = await renderPicker();
        expect(html).toContain('aria-label="Choose icon"');
        expect(html).toContain('aria-label="Icon help"');
        expect(html).toContain('aria-expanded="false"');
        expect(html).not.toContain(labels.hint);
        expect(html).not.toContain('https://iconify.design/');
    });

    it('does not allow opening help while the field is disabled', async () => {
        const html = await renderPicker(true);
        expect(html).toMatch(
            /<button[^>]*disabled[^>]*aria-label="Icon help"|<button[^>]*aria-label="Icon help"[^>]*disabled/,
        );
    });
});
