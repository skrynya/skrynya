export const themeModes = ['light', 'dark'] as const;
export type PaletteMode = (typeof themeModes)[number];
export const themeColors = [
    'accent',
    'text',
    'surface',
    'on_fill',
    'success',
    'error',
    'destructive',
    'warning',
    'info',
] as const;
export type ThemeColor = (typeof themeColors)[number];
export const filledThemeColors = [
    'accent',
    'success',
    'error',
    'destructive',
    'warning',
    'info',
] as const;
export type ThemePalette = Record<ThemeColor, string | null>;
export type ThemeValue = Record<PaletteMode, ThemePalette>;
export type WorkspaceTheme = {
    global: ThemeValue;
    defaults: ThemeValue;
    globalEffective: ThemeValue;
    effective: ThemeValue;
    canEditGlobal: boolean;
};

function palette(value: unknown): ThemePalette {
    const row =
        value && typeof value === 'object' && !Array.isArray(value)
            ? (value as Record<string, unknown>)
            : {};
    return Object.fromEntries(
        themeColors.map((key) => [
            key,
            typeof row[key] === 'string' ? row[key] : null,
        ]),
    ) as ThemePalette;
}
export function themeValue(value?: unknown): ThemeValue {
    const source =
        value && typeof value === 'object' && !Array.isArray(value)
            ? (value as Record<string, unknown>)
            : {};
    return { light: palette(source.light), dark: palette(source.dark) };
}
export function effectivePalette(
    palette: ThemePalette,
    fallback: ThemePalette,
): ThemePalette {
    return Object.fromEntries(
        themeColors.map((key) => [key, palette[key] ?? fallback[key]]),
    ) as ThemePalette;
}
