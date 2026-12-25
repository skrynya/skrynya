import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ThemeEditor from '@/components/forms/ThemeEditor.vue';
import GlobalThemeSettings from '@/components/system-settings/GlobalThemeSettings.vue';
import { themeValue, effectivePalette } from '@/types/theme';
import {
    paletteVariables,
    readableThemeColor,
    readableThemeText,
    readableFilledText,
} from '@/composables/useWorkspaceTheme';

const state = vi.hoisted(() => ({ processing: false, canEdit: true }));
vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            translations: {},
            workspace: {
                theme: {
                    global: themeValue(),
                    defaults,
                    canEditGlobal: state.canEdit,
                },
            },
        },
    }),
    useForm: (data: object) => ({
        ...data,
        processing: state.processing,
        isDirty: false,
        errors: {},
    }),
}));
vi.mock('@/routes/system-settings/theme', () => ({
    update: { url: () => '/system-settings/theme' },
}));
const defaults = themeValue({
    light: {
        accent: '#123456',
        text: '#222222',
        surface: '#f8fafc',
        success: '#00aa00',
        error: '#af0000',
        destructive: '#990000',
        warning: '#ffcc00',
        info: '#0066cc',
    },
    dark: {
        accent: '#abcdef',
        text: '#ffffff',
        surface: '#172033',
        success: '#00ff00',
        error: '#ff0000',
        destructive: '#ff5555',
        warning: '#ffeecc',
        info: '#00ccff',
    },
});
describe('theme editor and CSS palette', () => {
    it('independently resolves override and inherited colors', () => {
        const override = themeValue({
            light: { accent: '#ff0000' },
            dark: { info: '#778899', surface: '#222244' },
        });
        expect(effectivePalette(override.light, defaults.light)).toMatchObject({
            accent: '#ff0000',
            text: '#222222',
            surface: '#f8fafc',
        });
        expect(effectivePalette(override.dark, defaults.dark)).toMatchObject({
            accent: '#abcdef',
            info: '#778899',
            surface: '#222244',
        });
    });
    it('creates mode-specific role tokens and foreground contrast', () => {
        const vars = paletteVariables(defaults);
        expect(vars['--workspace-light-accent']).toBe('#123456');
        expect(vars['--workspace-light-surface']).toBe('#f8fafc');
        expect(vars['--workspace-dark-surface']).toBe('#172033');
        expect(vars['--workspace-light-surface-foreground']).toBeUndefined();
        expect(readableThemeText('#222222', 'light', '#111111')).toBe(false);
        expect(
            readableThemeText(
                readableThemeColor('#ffff00', 'light', '#d4c1d8'),
                'light',
                '#d4c1d8',
            ),
        ).toBe(true);
        expect(vars['--workspace-dark-accent']).toBe('#abcdef');
        expect(vars['--workspace-light-error']).toBe('#af0000');
        expect(vars['--workspace-light-destructive']).toBe('#990000');
        expect(vars['--workspace-dark-success-foreground']).toBe('#000000');
        expect(vars['--workspace-light-accent-foreground']).toBe('#ffffff');
        expect(
            readableThemeText(readableThemeColor('#ffff00', 'light'), 'light'),
        ).toBe(true);
        expect(readableThemeText('#ffffff', 'light')).toBe(false);
    });
    it('allows separate foreground on solid fills, with automatic contrast when unset', () => {
        const override = themeValue({
            light: { on_fill: '#ffffff' },
            dark: { on_fill: '#000000' },
        });
        const theme = {
            light: effectivePalette(override.light, defaults.light),
            dark: effectivePalette(override.dark, defaults.dark),
        };
        const vars = paletteVariables(theme);
        expect(vars['--workspace-light-success-foreground']).toBe('#ffffff');
        expect(vars['--workspace-dark-accent-foreground']).toBe('#000000');
        expect(vars['--workspace-light-text']).toBe('#222222');
        expect(readableFilledText(theme.light)).toBe(false);
        expect(readableFilledText(defaults.light)).toBe(true);
    });
    it('keeps the saved theme submit action saturated and available unless processing', async () => {
        const render = () =>
            renderToString(
                createSSRApp({ render: () => h(GlobalThemeSettings) }),
            );
        const submit = (html: string) =>
            html.match(/<button[^>]*type="submit"[^>]*>/)?.[0] ?? '';
        const ready = submit(await render());
        expect(ready).toContain('bg-primary');
        expect(ready).not.toMatch(/\sdisabled(?:[\s=>])/);
        state.processing = true;
        expect(submit(await render())).toMatch(/\sdisabled(?:[\s=>])/);
        state.processing = false;
        state.canEdit = false;
        expect(submit(await render())).toBe('');
        state.canEdit = true;
    });
    it('renders the active palette and previews all semantic roles', async () => {
        const html = await renderToString(
            createSSRApp({
                render: () =>
                    h(ThemeEditor, {
                        id: 'theme',
                        fallback: defaults,
                        modelValue: themeValue(),
                        inherit: true,
                    }),
            }),
        );
        expect(html).toContain('theme-light-accent');
        expect(html).toContain('theme-light-error');
        expect(html).toContain('theme-light-surface');
        expect(html).toContain('theme-light-on_fill');
        expect(html).toContain('appearance.theme_group_base');
        expect(html).toContain('appearance.theme_group_states');
        expect(html).toContain('grid-cols-[2.5rem_minmax(0,1fr)_2.5rem]');
        expect(html).toContain('appearance.theme_color_inherited');
        expect(html).toContain('appearance.theme_color_auto');
        expect(html).toContain('aria-label="appearance.accent_inherit"');
        expect(html).not.toContain('flex flex-wrap items-center gap-2');
        expect(html).toContain('background-color:#f8fafc');
        expect(html).toContain('theme-light-destructive');
        expect(html).not.toContain('theme-dark-accent');
        expect(html).toContain('appearance.theme_preview');
        expect(html).toContain('appearance.theme_colors.info');
    });
});
