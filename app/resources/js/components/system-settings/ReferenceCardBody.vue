<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import EntityStatusBadge from '@/components/directory/EntityStatusBadge.vue';
import { __ } from '@/composables/useTranslation';
import type { ReferenceRow } from '@/types/system-settings';

const props = defineProps<{ row: ReferenceRow; icons: boolean }>();
const details = computed(() =>
    Object.entries(props.row.details ?? {}).filter(([, value]) => !!value),
);
</script>

<template>
    <div class="min-w-0" :class="!icons && 'flex-1'">
        <h3
            class="text-sm font-semibold break-words text-card-foreground"
            :class="icons && 'font-mono'"
        >
            {{ row.name }}
        </h3>
        <div
            v-if="row.code || row.active !== undefined"
            class="mt-2 flex flex-wrap items-center gap-1.5"
        >
            <Badge v-if="row.code" variant="outline">{{ row.code }}</Badge>
            <EntityStatusBadge
                v-if="row.active !== undefined"
                :active="row.active"
                :label="
                    __(
                        'system_settings.' +
                            (row.active ? 'active' : 'inactive'),
                    )
                "
            />
        </div>
        <p v-if="row.description" class="mt-2 text-xs text-muted-foreground">
            {{ row.description }}
        </p>
        <dl v-if="details.length" class="mt-2 space-y-1 text-xs">
            <div
                v-for="[key, value] in details"
                :key="key"
                class="flex flex-wrap gap-x-2"
            >
                <dt class="text-muted-foreground">
                    {{ __('system_settings.fields.' + key) }}:
                </dt>
                <dd class="break-words text-card-foreground">{{ value }}</dd>
            </div>
        </dl>
    </div>
</template>
