import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig, lazyPlugins } from 'vite-plus';

const publicHost = process.env.VITE_PUBLIC_HOST;
const publicVitePort = Number(process.env.VITE_PORT ?? 5174);
const publicAppPort = Number(process.env.VITE_PUBLIC_APP_PORT ?? 8087);

export default defineConfig({
    plugins: lazyPlugins(() => [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        wayfinder({
            formVariants: true,
        }),
    ]),
    test: {
        include: ['tests/Frontend/**/*.{test,spec}.{ts,tsx,js,jsx}'],
        // Print CSS is imported as raw text and embedded into standalone documents.
        css: { include: [/stickers\/engine\/styles\/.*\.css(?:\?raw)?$/] },
    },
    server: {
        ...(publicHost
            ? {
                  origin: `http://${publicHost}:${publicVitePort}`,
                  cors: {
                      origin: [
                          `http://${publicHost}:${publicAppPort}`,
                          `http://localhost:${publicAppPort}`,
                          `http://127.0.0.1:${publicAppPort}`,
                      ],
                  },
                  hmr: {
                      host: publicHost,
                      clientPort: publicVitePort,
                  },
              }
            : {}),
        watch: {
            // Docker bind mounts can miss file-add events, leaving Inertia page globs stale.
            usePolling: process.env.LARAVEL_SAIL === '1',
            interval: 500,
            ignored: [
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ],
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
});
