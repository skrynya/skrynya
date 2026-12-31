import { stickerTypes, type StickerType } from '@/types/stickers';
import { validAccentColor } from '@/composables/useWorkspaceAccent';
import { DEFAULT_ENTITY_COLORS } from './engine/stickerEntityColors';

export type StickerPalette = Record<string, string>;
export type StickerPaletteOverrides = Record<StickerType, string | null>;
export type StickerPaletteEditorData = {
    overrides: Partial<StickerPaletteOverrides>;
    fallback: StickerPalette;
};

export function paletteValue(
    value?: Partial<StickerPaletteOverrides> | null,
): StickerPaletteOverrides {
    return Object.fromEntries(
        stickerTypes.map((type) => [
            type,
            validAccentColor(value?.[type]) ? value[type] : null,
        ]),
    ) as StickerPaletteOverrides;
}

export function resolveStickerPalette(
    ...layers: (
        | Partial<StickerPaletteOverrides>
        | StickerPalette
        | null
        | undefined
    )[]
): StickerPalette {
    const result = { ...DEFAULT_ENTITY_COLORS };
    for (const layer of layers) {
        for (const type of stickerTypes) {
            const color = layer?.[type];
            if (validAccentColor(color)) result[type] = color;
        }
    }
    return result;
}

export function validStickerPalette(value: StickerPaletteOverrides): boolean {
    return stickerTypes.every(
        (type) => value[type] === null || validAccentColor(value[type]),
    );
}
