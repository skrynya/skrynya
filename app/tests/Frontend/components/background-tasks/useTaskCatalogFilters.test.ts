import { describe, expect, it } from 'vite-plus/test';
import { effectScope, nextTick, ref } from 'vue';
import { useTaskCatalogFilters } from '@/components/background-tasks/useTaskCatalogFilters';
import type { BackgroundTask } from '@/types/background-tasks';

describe('task catalog filters', () => {
    it('combines category and case-insensitive search and resets removed categories', async () => {
        const scope = effectScope();
        const tasks = ref([
            {
                key: 'permissions.sync',
                name: 'Синхронізація дозволів',
                description: null,
                category: 'system',
            },
            {
                key: 'backup.create',
                name: 'Резервна копія',
                description: 'Архів даних',
                category: 'maintenance',
            },
        ] as BackgroundTask[]);
        const catalog = scope.run(() =>
            useTaskCatalogFilters(() => tasks.value),
        )!;
        expect(catalog.categories.value).toEqual([
            'all',
            'system',
            'maintenance',
        ]);
        catalog.search.value = ' АРХІВ ';
        expect(catalog.visible.value.map(({ key }) => key)).toEqual([
            'backup.create',
        ]);
        catalog.category.value = 'system';
        expect(catalog.visible.value).toEqual([]);
        catalog.search.value = 'PERMISSIONS';
        expect(catalog.visible.value.map(({ key }) => key)).toEqual([
            'permissions.sync',
        ]);
        tasks.value = tasks.value.slice(1);
        await nextTick();
        expect(catalog.category.value).toBe('all');
        catalog.search.value = '';
        expect(catalog.visible.value.map(({ key }) => key)).toEqual([
            'backup.create',
        ]);
        scope.stop();
    });
});
