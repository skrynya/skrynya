import { onBeforeUnmount, watchEffect, type Ref } from 'vue';
import {
    accentForeground,
    contrastRatio,
    logoOrnament,
    validAccentColor,
} from './useWorkspaceAccent';
import {
    themeColors,
    filledThemeColors,
    themeModes,
    type PaletteMode,
    type ThemeValue,
    type ThemePalette,
} from '@/types/theme';

function surfaces(mode: PaletteMode, surface?: string | null): string[] {
    return [
        validAccentColor(surface)
            ? surface
            : mode === 'light'
              ? '#ffffff'
              : '#1f2937',
        mode === 'light' ? '#f3f4f6' : '#111827',
    ];
}

export function readableThemeText(
    color: string | null,
    mode: PaletteMode,
    surface?: string | null,
): boolean {
    return (
        validAccentColor(color) &&
        surfaces(mode, surface).every(
            (background) => contrastRatio(color, background) >= 4.5,
        )
    );
}

/** Find the nearest readable tint on both surfaces, or maximize minimum contrast. */
export function readableThemeColor(
    color: string,
    mode: PaletteMode,
    surface?: string | null,
): string {
    const channels = [1, 3, 5].map((offset) =>
        Number.parseInt(color.slice(offset, offset + 2), 16),
    );
    const backgrounds = surfaces(mode, surface);
    const minContrast = (candidate: string) =>
        Math.min(
            ...backgrounds.map((background) =>
                contrastRatio(candidate, background),
            ),
        );
    let best = color;
    let bestContrast = minContrast(color);
    const targets = mode === 'light' ? [0, 255] : [255, 0];
    for (let i = 0; i <= 100; i++) {
        for (const target of targets) {
            const candidate =
                '#' +
                channels
                    .map((channel) =>
                        Math.round(channel + ((target - channel) * i) / 100)
                            .toString(16)
                            .padStart(2, '0'),
                    )
                    .join('');
            const contrast = minContrast(candidate);
            if (contrast >= 4.5) return candidate;
            if (contrast > bestContrast) {
                best = candidate;
                bestContrast = contrast;
            }
        }
    }
    return best;
}

export function filledForeground(
    color: string,
    override?: string | null,
): string {
    return validAccentColor(override) ? override : accentForeground(color);
}

export function readableFilledText(palette: ThemePalette): boolean {
    if (!validAccentColor(palette.on_fill)) return true;
    const foreground = palette.on_fill;
    return filledThemeColors.every((role) => {
        const background = palette[role];
        return (
            !validAccentColor(background) ||
            contrastRatio(foreground, background) >= 4.5
        );
    });
}

export function paletteVariables(theme: ThemeValue): Record<string, string> {
    const variables: Record<string, string> = {};
    for (const mode of themeModes) {
        for (const key of themeColors) {
            const color = theme[mode][key];
            if (!validAccentColor(color)) continue;
            const base = `--workspace-${mode}-${key}`;
            variables[base] = color;
            if (key !== 'text' && key !== 'surface' && key !== 'on_fill') {
                variables[base + '-foreground'] = filledForeground(
                    color,
                    theme[mode].on_fill,
                );
                variables[base + '-text'] = readableThemeColor(
                    color,
                    mode,
                    theme[mode].surface,
                );
            }
            if (key === 'accent')
                variables[`--workspace-${mode}-ornament`] = logoOrnament(color);
        }
    }
    return variables;
}

export function useWorkspaceTheme(
    theme: Readonly<Ref<ThemeValue | null | undefined>>,
) {
    let previous: string[] = [];
    function reset() {
        if (typeof document === 'undefined') return;
        const root = document.documentElement;
        for (const key of previous) root.style.removeProperty(key);
        previous = [];
        root.removeAttribute('data-workspace-theme');
    }
    watchEffect(() => {
        if (typeof document === 'undefined') return;
        reset();
        if (!theme.value) return;
        const root = document.documentElement;
        const vars = paletteVariables(theme.value);
        for (const [key, value] of Object.entries(vars))
            root.style.setProperty(key, value);
        previous = Object.keys(vars);
        root.setAttribute('data-workspace-theme', '');
    });
    onBeforeUnmount(reset);
}
