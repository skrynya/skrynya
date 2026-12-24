import { defineAsyncComponent, defineComponent, h, markRaw } from 'vue';
import type { Component } from 'vue';
import { CircleHelp } from '@lucide/vue';
import BiskitShieldKey from '@/components/icons/BiskitShieldKey.vue';

// Vite discovers the installed Lucide components automatically; each icon loads on demand.
const lucide = import.meta.glob<Component>(
    [
        '../../../node_modules/@lucide/vue/dist/esm/icons/*.mjs',
        '!../../../node_modules/@lucide/vue/dist/esm/icons/index.mjs',
    ],
    { import: 'default' },
);
const localIcons: Readonly<Record<string, Component>> = {
    'biskit:shield-key': BiskitShieldKey,
};
// These identifiers were saved by older versions of the app or Lucide.
const lucideAliases: Readonly<Record<string, string>> = {
    'ruler-horizontal': 'ruler',
    'alert-circle': 'circle-exclamation-point',
    bike: 'person-cycling',
    'building-2': 'building-complex',
    'circle-help': 'circle-question-mark',
    'loader-2': 'loader-circle',
    'more-horizontal': 'ellipsis',
    'trash-2': 'trash',
    'triangle-alert': 'triangle-exclamation-point',
};
function lucideLoader(name: string) {
    const canonical = Object.hasOwn(lucideAliases, name)
        ? lucideAliases[name]
        : name;
    if (canonical === 'index') return undefined;
    return lucide[
        '../../../node_modules/@lucide/vue/dist/esm/icons/' + canonical + '.mjs'
    ];
}

const cache = new Map<string, Component>();
const lucideCache = new Map<string, Component>();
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
        Boolean(lucideLoader(normalizeIconName(name))) || hasIconNamespace(name)
    );
}

export function useDynamicIcon() {
    function getIcon(
        name?: string,
        fallback: Component = CircleHelp,
    ): Component {
        const trimmed = name?.trim();
        if (!trimmed) return fallback;
        // Bundled namespaced icons (e.g. navigation) must not depend on the remote API.
        if (Object.hasOwn(localIcons, trimmed)) return localIcons[trimmed]!;
        const parsed = parseIconName(trimmed);
        const local = normalizeIconName(parsed.name);
        if (!parsed.namespace || parsed.namespace === 'lucide') {
            const loader = lucideLoader(local);
            if (loader) {
                const cached = lucideCache.get(local);
                if (cached) return cached;
                const component = markRaw(
                    defineAsyncComponent({
                        loader,
                        delay: 0,
                        errorComponent: CircleHelp,
                    }),
                );
                lucideCache.set(local, component);
                return component;
            }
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
