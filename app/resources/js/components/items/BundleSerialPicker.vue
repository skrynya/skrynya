<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import SchemaSearchDropdown from '@/components/forms/SchemaSearchDropdown.vue';
import { __ } from '@/composables/useTranslation';
import { bundleSerialChoices } from '@/routes/items';

const props = defineProps<{
    organizationId: number;
    bundleId: number;
    componentId: number;
    label: string;
    requiredCount: number;
    disabled?: boolean;
}>();
const value = defineModel<number[]>({ required: true });
const search = ref('');
const results = ref<{ id: number; label: string }[]>([]);
const labels = ref<Record<number, string>>({});
const error = ref(false);
const loading = ref(false);
const options = computed(() =>
    results.value
        .filter((row) => !value.value.includes(row.id))
        .map((row) => ({
            value: row.id,
            label: row.label,
            disabled: false,
            selected: false,
        })),
);
watch(
    search,
    (query, _, onCleanup) => {
        const controller = new AbortController();
        const timer = setTimeout(
            async () => {
                loading.value = true;
                error.value = false;
                try {
                    const url = new URL(
                        bundleSerialChoices.url({
                            organization: props.organizationId,
                            item: props.bundleId,
                        }),
                        window.location.origin,
                    );
                    url.searchParams.set(
                        'component_id',
                        String(props.componentId),
                    );
                    if (query) url.searchParams.set('search', query);
                    const response = await fetch(url, {
                        headers: { Accept: 'application/json' },
                        signal: controller.signal,
                    });
                    if (!response.ok)
                        throw new Error('Serial options unavailable');
                    const body = (await response.json()) as {
                        data: { id: number; label: string }[];
                    };
                    if (!controller.signal.aborted) results.value = body.data;
                } catch {
                    if (!controller.signal.aborted) {
                        results.value = [];
                        error.value = true;
                    }
                } finally {
                    if (!controller.signal.aborted) loading.value = false;
                }
            },
            query ? 200 : 0,
        );
        onCleanup(() => {
            clearTimeout(timer);
            controller.abort();
        });
    },
    { immediate: true },
);
function add(id: string | number) {
    const row = results.value.find((row) => row.id === Number(id));
    if (
        !row ||
        value.value.length >= props.requiredCount ||
        value.value.includes(row.id)
    )
        return;
    labels.value[row.id] = row.label;
    value.value = [...value.value, row.id];
}
</script>
<template>
    <div class="space-y-2 rounded-lg border border-border p-3">
        <div class="flex items-center justify-between gap-2">
            <label class="text-sm font-medium">{{ label }}</label
            ><Badge variant="secondary"
                >{{ value.length }} / {{ requiredCount }}</Badge
            >
        </div>
        <div v-if="value.length" class="flex flex-wrap gap-2">
            <Badge v-for="id in value" :key="id" variant="outline"
                >{{ labels[id] ?? id
                }}<Button
                    size="icon-sm"
                    variant="ghost"
                    type="button"
                    class="size-5"
                    :aria-label="__('item.bundle_remove_component')"
                    @click="value = value.filter((selected) => selected !== id)"
                    ><DynamicIcon name="x" class="size-3" /></Button
            ></Badge>
        </div>
        <SchemaSearchDropdown
            v-if="value.length < requiredCount"
            :id="'bundle-serial-' + componentId"
            v-model:search="search"
            :options="options"
            fallback="hash"
            single
            :placeholder="__('item.bundle_select_serial')"
            :disabled="disabled"
            @choose="add"
        />
        <p v-if="loading" class="text-xs text-muted-foreground">
            {{ __('common_ui.loading') }}
        </p>
        <p v-if="error" class="text-sm text-error-text">
            {{ __('common_ui.error') }}
        </p>
    </div>
</template>
