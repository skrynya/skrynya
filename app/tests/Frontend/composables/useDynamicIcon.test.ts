import { describe, expect, it } from 'vite-plus/test';
import {
    isSelectableIcon,
    normalizeIconName,
    useDynamicIcon,
} from '@/composables/useDynamicIcon';
import { CircleHelp } from '@lucide/vue';

describe('automatic icon resolution', () => {
    it('recognizes Lucide icons not present in the old catalog and preserves legacy names', () => {
        expect(isSelectableIcon('alarm-clock')).toBe(true);
        expect(isSelectableIcon('Trash2')).toBe(true);
        expect(isSelectableIcon('ruler-horizontal')).toBe(true);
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
