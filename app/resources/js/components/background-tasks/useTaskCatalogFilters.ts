import { computed, ref, watch } from 'vue';
import type { BackgroundTask } from '@/types/background-tasks';

export function useTaskCatalogFilters(tasks: () => BackgroundTask[]) {
    const category = ref('all');
    const search = ref('');
    const categories = computed(() =>
        Array.from(new Set(['all', ...tasks().map((task) => task.category)])),
    );
    const query = computed(() => search.value.trim().toLocaleLowerCase());
    const visible = computed(() =>
        tasks().filter(
            (task) =>
                (category.value === 'all' ||
                    task.category === category.value) &&
                [task.name, task.description, task.key].some((value) =>
                    value?.toLocaleLowerCase().includes(query.value),
                ),
        ),
    );

    watch(categories, (available) => {
        if (!available.includes(category.value)) category.value = 'all';
    });

    return { category, search, categories, visible };
}
