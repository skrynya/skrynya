import { describe, expect, it } from 'vite-plus/test';
import {
    isSelectableIcon,
    normalizeIconName,
    useDynamicIcon,
} from '@/composables/useDynamicIcon';
import { CircleHelp } from '@lucide/vue';
import { addIcon } from '@iconify/vue';
import { createSSRApp, h } from 'vue';
import { renderToString } from 'vue/server-renderer';
import DynamicIcon from '@/components/DynamicIcon.vue';

describe('automatic icon resolution', () => {
    it('recognizes Lucide icons not present in the old catalog and preserves legacy names', () => {
        expect(isSelectableIcon('alarm-clock')).toBe(true);
        expect(isSelectableIcon('Trash2')).toBe(true);
        expect(isSelectableIcon('ruler-horizontal')).toBe(true);
        expect(isSelectableIcon('history')).toBe(true);
        expect(normalizeIconName('refridgerator')).toBe('refrigerator');
        expect(isSelectableIcon('index')).toBe(false);
        expect(isSelectableIcon('not-a-real-lucide-icon')).toBe(false);
    });

    it('uses the default fallback only for missing unqualified icons and caches components', () => {
        const { getIcon } = useDynamicIcon();
        expect(getIcon('not-a-real-lucide-icon')).toBe(CircleHelp);
        expect(getIcon('alarm-clock')).not.toBe(CircleHelp);
        expect(getIcon('alarm-clock')).toBe(getIcon('lucide:alarm-clock'));
        expect(getIcon('biskit:shield-key')).not.toBe(CircleHelp);
        expect(getIcon('fluent:conference-room-28-filled')).not.toBe(
            CircleHelp,
        );
    });
});

it('actually loads the new Lucide component and a compatible legacy icon', async () => {
    const { getIcon } = useDynamicIcon();
    for (const name of ['alarm-clock', 'building-2', 'trash-2', 'loader-2']) {
        const component = getIcon(name) as {
            __asyncLoader?: () => Promise<unknown>;
        };
        expect(typeof component.__asyncLoader).toBe('function');
        expect(await component.__asyncLoader!()).toBeTruthy();
    }
});

it('renders the history clock rather than the missing-icon fallback', async () => {
    const html = await renderToString(
        createSSRApp({
            render: () => h(DynamicIcon, { name: 'history', size: 24 }),
        }),
    );
    expect(html).toContain('lucide-rotate-ccw-clock');
    expect(html).not.toContain('lucide-circle-question-mark');
});

it('renders arbitrary namespaced icons through the shared DynamicIcon and caches their resolver', async () => {
    const { getIcon } = useDynamicIcon();
    for (const name of [
        'fluent:conference-room-28-filled',
        'biskit:shield-key',
        'mdi:archive',
    ]) {
        addIcon(name, { body: '<path d="M0 0h16v16H0z"/>' });
        expect(isSelectableIcon(name)).toBe(true);
        expect(getIcon(name)).toBe(getIcon(name));
        const html = await renderToString(
            createSSRApp({
                render: () => h(DynamicIcon, { name, size: 24, ssr: true }),
            }),
        );
        expect(html).toContain('<svg');
        expect(html).toContain('width="24"');
        expect(html).toContain('height="24"');
        expect(html).toContain('M0 0h16v16H0z');
    }
});
