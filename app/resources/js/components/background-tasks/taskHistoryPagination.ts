import { index } from '@/routes/background-tasks';
import type {
    TaskHistory,
    TaskHistoryFilter,
    TaskScope,
} from '@/types/background-tasks';
import type { DirectoryPage } from '@/types/ui';

export function taskHistoryPagination(
    history: TaskHistory,
    scope: TaskScope,
    filters: TaskHistoryFilter,
): DirectoryPage {
    const url = (page: number) =>
        index.url({
            query: {
                scope: scope.type,
                key: filters.key,
                status: filters.status,
                page,
            },
        });

    return {
        current_page: history.current_page,
        last_page: history.last_page,
        prev_page_url:
            history.current_page > 1 ? url(history.current_page - 1) : null,
        next_page_url:
            history.current_page < history.last_page
                ? url(history.current_page + 1)
                : null,
    };
}
