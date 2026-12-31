import { fileURLToPath, URL } from 'node:url';
import { defineConfig } from 'vite-plus';

const path = (relative: string) =>
    fileURLToPath(new URL(relative, import.meta.url));

export default defineConfig({
    publicDir: false,
    resolve: {
        alias: [
            {
                find: '@/composables/useTranslation',
                replacement: path(
                    './resources/js/components/stickers/server/translation.ts',
                ),
            },
            {
                find: '@inertiajs/vue3',
                replacement: path(
                    './resources/js/components/stickers/server/inertia.ts',
                ),
            },
            { find: '@', replacement: path('./resources/js') },
        ],
    },
    ssr: { noExternal: true },
    build: {
        ssr: path('./resources/js/components/stickers/server/render.ts'),
        target: 'node22',
        outDir: 'bootstrap/sticker-renderer',
        emptyOutDir: true,
        rollupOptions: { output: { entryFileNames: 'render.mjs' } },
    },
});
