import { describe, expect, it } from 'vite-plus/test';
import { taskHistoryPagination } from '@/components/background-tasks/taskHistoryPagination';

describe('task history pagination', () => {
    it('preserves task filters and scope and prevents navigation outside the result pages', () => {
        const history = { data: [], current_page: 2, last_page: 3, total: 50 };
        const filters = { key: 'permissions.sync', status: 'failed' as const };
        const scope = { type: 'organization' as const, id: '123' };
        const page = taskHistoryPagination(history, scope, filters);
        const previous = new URL(page.prev_page_url!, 'https://example.test');
        expect(previous.pathname).toBe('/background-tasks');
        expect(Object.fromEntries(previous.searchParams)).toEqual({
            scope: 'organization',
            key: 'permissions.sync',
            status: 'failed',
            page: '1',
        });
        expect(
            new URL(
                page.next_page_url!,
                'https://example.test',
            ).searchParams.get('page'),
        ).toBe('3');
        expect(
            taskHistoryPagination(
                { ...history, current_page: 1 },
                scope,
                filters,
            ).prev_page_url,
        ).toBeNull();
        expect(
            taskHistoryPagination(
                { ...history, current_page: 3 },
                scope,
                filters,
            ).next_page_url,
        ).toBeNull();
    });
});
