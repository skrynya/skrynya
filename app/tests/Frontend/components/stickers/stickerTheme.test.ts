import { beforeEach, expect, it, vi } from 'vite-plus/test';
import {
    COLOR_PRESETS,
    DEFAULT_ENTITY_COLORS,
    STICKER_ENTITY_TYPES,
    getItemTypeTheme,
    getLocalizedEntityType,
    getModelTheme,
    getStickerHeaderBadgeText,
    themeFromColor,
} from '@/components/stickers/engine/stickerTheme';
import { stickerTypes } from '@/types/stickers';

const { page, locale, translations } = vi.hoisted(() => ({
    page: vi.fn(),
    locale: vi.fn(() => 'en'),
    translations: {
        'stickers.entity_item': 'Предмет',
        'stickers.entity_container': 'Контейнер',
        entity_floor: 'Поверх',
        'container_type.crate': 'Ящик',
    } as Record<string, string>,
}));

vi.mock('@inertiajs/vue3', () => ({ usePage: page }));
vi.mock('@/composables/useTranslation', () => ({
    __: (key: string) => translations[key] ?? key,
    getCurrentLocale: locale,
}));

beforeEach(() => {
    page.mockReset();
    page.mockReturnValue({ props: {} });
    locale.mockReturnValue('en');
});

it('uses the same configured default color for every supported sticker type', () => {
    expect(Object.keys(DEFAULT_ENTITY_COLORS).sort()).toEqual(
        [...stickerTypes].sort(),
    );
    for (const { type, defaultColor } of STICKER_ENTITY_TYPES) {
        expect(DEFAULT_ENTITY_COLORS[type]).toBe(defaultColor);
        expect(getModelTheme(type).primaryColor).toBe(defaultColor);
    }
    expect(getItemTypeTheme('serialized').bulletColor).toBe('#059669');
    expect(getItemTypeTheme('unknown').bulletColor).toBe('#0284c7');
    expect(getModelTheme('unknown').primaryColor).toBe(
        DEFAULT_ENTITY_COLORS.container,
    );
});

it('resolves a preset by name or HEX, and preserves custom foreground contrast', () => {
    for (const preset of COLOR_PRESETS) {
        const theme = themeFromColor(preset.key.toUpperCase());
        expect(theme).toEqual(themeFromColor(preset.hex));
        expect(theme.primaryColor).toBe(preset.hex);
        expect(theme.borderClass).toBe(preset.border);
        expect(theme.badgeClass).toBe(preset.badge);
    }
    expect(themeFromColor('fefefe')).toMatchObject({
        primaryColor: '#fefefe',
        badgeText: '#000000',
        headerText: '#111827',
    });
    expect(themeFromColor('bad color').primaryColor).toBe('#334155');
    expect(getModelTheme('ITEM', true, { item: '#224466' }).primaryColor).toBe(
        '#224466',
    );
    expect(getModelTheme('item', true, { item: 'bad' }).primaryColor).toBe(
        '#059669',
    );
    expect(getModelTheme('item', false, { item: '#224466' })).toMatchObject({
        primaryColor: '#111827',
        badgeText: '#ffffff',
    });
});

it('resolves entity translations with the root-key and raw-name fallbacks', () => {
    expect(getLocalizedEntityType('ITEM')).toBe('Предмет');
    expect(getLocalizedEntityType('floor')).toBe('Поверх');
    expect(getLocalizedEntityType('Custom')).toBe('Custom');
    expect(getStickerHeaderBadgeText({ type: 'serial_number' })).toBe(
        'Предмет',
    );
    expect(getStickerHeaderBadgeText(null)).toBe('');
});

it('prefers names attached to the entity or supplied by the API over registry values', () => {
    page.mockReturnValue({
        props: { container_types: [{ code: 'box', name: 'Registry Box' }] },
    });
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type_name: 'Root',
            entity: {
                container_type_name: ' API name ',
                container_type: { code: 'box', name: 'Box' },
            },
        }),
    ).toBe('API name');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type: {
                code: 'box',
                name: 'Name',
                translated_name: ' Localized ',
            },
        }),
    ).toBe('Localized');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type_name: 'Root',
        }),
    ).toBe('Root');
    expect(page).not.toHaveBeenCalled();
});

it('looks up a registered container type by code or id using the active locale', () => {
    page.mockReturnValue({
        props: {
            locale: 'uk',
            availableContainerTypes: [
                {
                    id: 10,
                    code: 'box',
                    translations: { uk: { name: 'Коробка XL' } },
                    name: 'Box XL',
                },
                { id: 23, code: 'custom', translated_name: 'Зареєстрований' },
            ],
        },
    });
    expect(
        getStickerHeaderBadgeText({ type: 'container', container_type: 'BOX' }),
    ).toBe('Коробка XL');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            entity: { container_type_id: '23' },
        }),
    ).toBe('Зареєстрований');
});

it('keeps legacy fallbacks without requiring a registered container type', () => {
    page.mockImplementation(() => {
        throw new Error('no page');
    });
    expect(
        getStickerHeaderBadgeText({ type: 'container', container_type: 'box' }),
    ).toBe('Box');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type: 'package',
        }),
    ).toBe('Package');
    locale.mockReturnValue('uk');
    expect(
        getStickerHeaderBadgeText({ type: 'container', container_type: 'box' }),
    ).toBe('Коробка');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type: 'package',
        }),
    ).toBe('Пакунок');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type: 'crate',
        }),
    ).toBe('Ящик');
    expect(
        getStickerHeaderBadgeText({
            type: 'container',
            container_type: 'custom',
        }),
    ).toBe('Custom');
    expect(getStickerHeaderBadgeText({ type: 'container' })).toBe('Контейнер');
});
