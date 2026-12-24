import { describe, expect, it, vi } from 'vite-plus/test';
import {
    groupPermissions,
    operationPresentation,
} from '@/lib/accessPermissions';

vi.mock('@/composables/useTranslation', () => ({ __: (key: string) => key }));

describe('server-driven permission appearance', () => {
    it('uses configured icons and tone instead of maintaining a frontend permission catalog', () => {
        const presentation = {
            groupIcon: 'archive',
            icon: 'layout-grid',
            tone: 'indigo',
        } as const;
        const row = { name: 'equipments.layout-edit', presentation };
        expect(groupPermissions([row])[0]?.icon).toBe('archive');
        expect(operationPresentation(row.name, row.presentation)).toEqual({
            label: 'layout-edit',
            icon: 'layout-grid',
            tone: 'indigo',
        });
    });

    it('preserves grouping and safe fallbacks when metadata is absent', () => {
        expect(groupPermissions([{ name: 'unknown.action' }])[0]?.icon).toBe(
            'folder',
        );
        expect(operationPresentation('unknown.action')).toEqual({
            label: 'action',
            icon: 'key-round',
            tone: 'neutral',
        });
    });
});
