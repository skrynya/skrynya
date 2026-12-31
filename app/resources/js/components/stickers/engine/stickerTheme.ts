/** Public compatibility entry point for sticker themes and labels. */
export {
    getLocalizedEntityType,
    getStickerHeaderBadgeText,
} from './stickerEntityLabels';
export {
    COLOR_PRESETS,
    type ColorPreset,
    type ThemePalette,
} from './stickerColorPresets';
export {
    STICKER_ENTITY_TYPES,
    DEFAULT_ENTITY_COLORS,
    getItemTypeTheme,
    type StickerEntityType,
} from './stickerEntityColors';
export {
    themeFromPalette,
    themeFromColor,
    getModelTheme,
} from './stickerModelTheme';
