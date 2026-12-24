import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { store, retry, cancel } from '@/routes/background-tasks/runs';
import type {
    BackgroundTask,
    TaskRun,
    TaskScope,
} from '@/types/background-tasks';
import { supportsSchemaField, type SchemaValue } from '@/types/form-schema';

type Action =
    | { type: 'run'; task: BackgroundTask }
    | { type: 'retry' | 'cancel'; run: TaskRun };

export function useTaskActions(scope: () => TaskScope) {
    const open = ref(false);
    const busy = ref(false);
    const error = ref<string | null>(null);
    const action = ref<Action | null>(null);
    const actionScope = ref<TaskScope | null>(null);
    const parameters = ref<Record<string, SchemaValue>>({});
    const fields = computed(() =>
        action.value?.type === 'run'
            ? (action.value.task.form?.fields ?? [])
            : [],
    );
    const supported = computed(() =>
        fields.value.every((field) => supportsSchemaField(field)),
    );

    function choose(next: Action) {
        action.value = next;
        actionScope.value = { ...scope() };
        parameters.value = {};
        error.value = null;
        open.value = true;
    }

    async function submit() {
        const selected = action.value;
        if (busy.value || !selected || !supported.value || !actionScope.value)
            return;
        const currentScope = scope();
        if (
            currentScope.type !== actionScope.value.type ||
            currentScope.id !== actionScope.value.id
        ) {
            error.value = 'not_found';
            return;
        }
        busy.value = true;
        error.value = null;
        const selectedScope = actionScope.value;
        const endpoint =
            selected.type === 'run'
                ? store.url(selected.task.key)
                : selected.type === 'retry'
                  ? retry.url(selected.run.id)
                  : cancel.url(selected.run.id);
        const token = document.cookie
            .split('; ')
            .find((item) => item.startsWith('XSRF-TOKEN='))
            ?.slice('XSRF-TOKEN='.length);
        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    ...(token
                        ? { 'X-XSRF-TOKEN': decodeURIComponent(token) }
                        : {}),
                },
                body: JSON.stringify({
                    scope: selectedScope.type,
                    scope_id: selectedScope.id,
                    ...(selected.type === 'run'
                        ? { parameters: parameters.value }
                        : {}),
                }),
            });
            if (!response.ok) {
                const result = await response.json().catch(() => null);
                error.value =
                    typeof result?.code === 'string' ? result.code : 'failed';
                return;
            }
            open.value = false;
            router.reload({
                only: [
                    'scope',
                    'availableScopes',
                    'organizationName',
                    'tasks',
                    'history',
                    'stats',
                ],
            });
        } catch {
            error.value = 'failed';
        } finally {
            busy.value = false;
        }
    }

    return {
        open,
        busy,
        error,
        action,
        parameters,
        fields,
        supported,
        choose,
        submit,
    };
}
