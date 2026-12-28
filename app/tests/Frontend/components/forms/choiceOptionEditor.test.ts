import { describe, expect, it, vi } from 'vite-plus/test';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import ChoiceOptionsField from '@/components/forms/ChoiceOptionsField.vue';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { iconChoices: ['tag'] } }),
}));
import {
    emptyChoiceOption,
    putChoiceOption,
    validOptionColor,
} from '@/components/forms/choiceOptionEditor';

describe('compact choice option editor', () => {
    const steel = {
        value: 'Steel',
        icon: 'tag',
        color: '#556677',
        translations: { uk: 'Сталь', en: 'Steel' },
    };

    it('adds a trimmed decorated value without changing existing rows', () => {
        const rows = [steel];
        const next = putChoiceOption(rows, {
            ...emptyChoiceOption(),
            value: ' Cotton ',
            icon: 'shirt',
            color: '#ffcc00',
            foreground_color: '#123456',
        });
        expect(next).toEqual([
            steel,
            {
                value: 'Cotton',
                icon: 'shirt',
                color: '#ffcc00',
                foreground_color: '#123456',
                translations: {},
            },
        ]);
        expect(rows).toEqual([steel]);
    });

    it('renames a chip without discarding its translations', () => {
        expect(
            putChoiceOption(
                [steel],
                { ...steel, value: 'Stainless steel', translations: {} },
                0,
            ),
        ).toEqual([{ ...steel, value: 'Stainless steel' }]);
    });

    it('rejects blank, duplicate, invalid colors and oversized collections', () => {
        expect(
            putChoiceOption([steel], {
                ...emptyChoiceOption(),
                value: ' Steel ',
            }),
        ).toBeNull();
        expect(putChoiceOption([steel], emptyChoiceOption())).toBeNull();
        expect(
            putChoiceOption([steel], {
                ...emptyChoiceOption(),
                value: 'Cotton',
                color: 'red',
            }),
        ).toBeNull();
        expect(
            putChoiceOption([steel], {
                ...emptyChoiceOption(),
                value: 'Cotton',
                foreground_color: 'red',
            }),
        ).toBeNull();
        expect(validOptionColor(null)).toBe(true);
        expect(
            putChoiceOption(
                Array.from({ length: 200 }, (_, i) => ({
                    ...emptyChoiceOption(),
                    value: String(i),
                })),
                steel,
            ),
        ).toBeNull();
    });
});

it('renders one add input and compact decorated chips, without inline translations', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () =>
                h(ChoiceOptionsField, {
                    id: 'options',
                    label: 'Options',
                    modelValue: [
                        {
                            value: 'Cotton',
                            icon: null,
                            color: '#112233',
                            foreground_color: '#abcdef',
                            translations: { uk: 'Бавовна' },
                        },
                        {
                            value: 'Steel',
                            icon: 'tag',
                            color: null,
                            translations: { uk: 'Сталь' },
                        },
                    ],
                    iconCopy: {
                        choose: 'Choose icon',
                        search: 'Search icons',
                        empty: 'No icons',
                        clear: 'Clear',
                        custom: 'Custom',
                        sources: 'Sources',
                        default_library: 'Lucide',
                        hint: 'Hint',
                        help: 'Icon help',
                    },
                }),
        }),
    );
    expect(html.match(/data-slot="input"/g)).toHaveLength(1);
    expect(html).toContain('Cotton');
    expect(html).toContain('Steel');
    expect(html).toContain('#112233');
    expect(html).toContain('custom_attribute.option_foreground_color');
    expect(html).toContain('background-color:#112233;color:#abcdef;');
    expect(html).not.toContain('Бавовна');
    expect(html).not.toContain('Сталь');
    expect(html).not.toContain('Icon help');
    expect(
        html.match(/aria-label="custom_attribute.remove_option"/g),
    ).toHaveLength(2);
});
