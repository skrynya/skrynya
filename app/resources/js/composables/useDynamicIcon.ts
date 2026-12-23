import { defineAsyncComponent, defineComponent, h, markRaw } from 'vue';
import type { Component } from 'vue';
import { icons } from '@/lib/icons/catalog';

const cache = new Map<string, Component>();
const aliases: Record<string, string> = {
    mocrochip: 'microchip',
    refridgerator: 'refrigerator',
    home: 'house',
};
const namespacePattern = /^[a-z0-9][a-z0-9-]*:[a-z0-9][a-z0-9-]*$/;

export function normalizeIconName(name: string): string {
    const key = name
        .trim()
        .replace(/Icon$/, '')
        .replace(/([A-Z])([A-Z][a-z])/g, '$1-$2')
        .replace(/([a-z0-9])([A-Z])/g, '$1-$2')
        .replace(/([a-z])([0-9]+)/g, '$1-$2')
        .replace(/[_ ]+/g, '-')
        .toLowerCase();
    return Object.hasOwn(aliases, key) ? aliases[key]! : key;
}

export function hasIconNamespace(name: string): boolean {
    return name.length <= 128 && namespacePattern.test(name);
}

export function parseIconName(name: string): {
    namespace?: string;
    name: string;
} {
    if (!hasIconNamespace(name)) return { name };
    const [namespace, icon] = name.split(':');
    return { namespace, name: icon! };
}

export function isSelectableIcon(name: string): boolean {
    return (
        Object.hasOwn(icons, normalizeIconName(name)) || hasIconNamespace(name)
    );
}

export function useDynamicIcon() {
    function getIcon(
        name?: string,
        fallback: Component = icons.warehouse!,
    ): Component {
        const trimmed = name?.trim();
        if (!trimmed) return fallback;
        const parsed = parseIconName(trimmed);
        const local = normalizeIconName(parsed.name);
        if (
            (!parsed.namespace || parsed.namespace === 'lucide') &&
            Object.hasOwn(icons, local)
        ) {
            return icons[local]!;
        }
        if (!hasIconNamespace(trimmed)) return fallback;
        const existing = cache.get(trimmed);
        if (existing) return existing;
        const component = markRaw(
            defineAsyncComponent(async () => {
                const { Icon } = await import('@iconify/vue');
                return defineComponent({
                    inheritAttrs: false,
                    setup(_, { attrs }) {
                        return () => {
                            const { size, width, height, ...rest } = attrs;
                            return h(Icon, {
                                ...rest,
                                icon: trimmed,
                                width: (width ?? size) as
                                    | string
                                    | number
                                    | undefined,
                                height: (height ?? size) as
                                    | string
                                    | number
                                    | undefined,
                            });
                        };
                    },
                });
            }),
        );
        cache.set(trimmed, component);
        return component;
    }
    return { getIcon, hasIconNamespace, parseIconName };
}
