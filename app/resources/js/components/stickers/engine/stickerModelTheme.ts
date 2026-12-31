import {
    accentForeground,
    contrastRatio,
    validAccentColor,
} from '@/composables/useWorkspaceAccent';
import type { ModelTheme } from './types';
import { COLOR_PRESETS, type ThemePalette } from './stickerColorPresets';
import { DEFAULT_ENTITY_COLORS } from './stickerEntityColors';

const MONOCHROME_THEME: ModelTheme = {
    primaryColor: '#111827',
    bgColor: '#ffffff',
    borderColor: '#111827',
    badgeBg: '#111827',
    badgeText: '#ffffff',
    headerBorder: '#111827',
    headerText: '#111827',
    bulletColor: '#111827',
    bgClass: 'bg-white',
    borderClass: 'border-gray-900',
    badgeClass: 'bg-gray-900 text-white',
    headerBorderClass: 'border-gray-900',
    textClass: 'text-gray-900',
};

export function themeFromPalette(palette: ThemePalette): ModelTheme {
    const primary = palette.primary || palette.hex || '#0284c7';
    return {
        primaryColor: primary,
        bgColor: '#ffffff',
        borderColor: primary,
        badgeBg: primary,
        badgeText: accentForeground(primary),
        headerBorder: primary,
        headerText:
            contrastRatio(palette.text || primary, '#ffffff') >= 4.5
                ? palette.text || primary
                : '#111827',
        bulletColor: primary,
        bgClass: 'bg-white',
        borderClass: palette.border,
        badgeClass: palette.badge,
        headerBorderClass: palette.border,
        textClass: palette.textClass,
    };
}

export function themeFromColor(colorOrKey?: string | null): ModelTheme {
    if (!colorOrKey) {
        return themeFromColor(DEFAULT_ENTITY_COLORS.container);
    }

    const trimmed = colorOrKey.trim();
    const preset = COLOR_PRESETS.find(
        (p) =>
            p.key === trimmed.toLowerCase() ||
            p.hex.toLowerCase() === trimmed.toLowerCase(),
    );

    if (preset) {
        return themeFromPalette(preset);
    }

    const candidate = trimmed.startsWith('#') ? trimmed : `#${trimmed}`;
    const hex = /^#[0-9a-f]{6}$/i.test(candidate) ? candidate : '#334155';

    return {
        primaryColor: hex,
        bgColor: '#ffffff',
        borderColor: hex,
        badgeBg: hex,
        badgeText: accentForeground(hex),
        headerBorder: hex,
        headerText: contrastRatio(hex, '#ffffff') >= 4.5 ? hex : '#111827',
        bulletColor: hex,
        bgClass: 'bg-white',
        borderClass: '',
        badgeClass: 'text-white',
        headerBorderClass: '',
        textClass: '',
    };
}

export function getModelTheme(
    type?: string | null,
    isColored: boolean = true,
    overrideColors?: Record<string, string>,
): ModelTheme {
    if (!isColored) {
        return MONOCHROME_THEME;
    }

    const lowerType = type?.toLowerCase() ?? 'container';
    const override = overrideColors?.[lowerType];
    return themeFromColor(
        validAccentColor(override)
            ? override
            : (DEFAULT_ENTITY_COLORS[lowerType] ??
                  DEFAULT_ENTITY_COLORS.container),
    );
}
