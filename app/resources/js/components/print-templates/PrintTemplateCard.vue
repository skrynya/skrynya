<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import { Badge } from '@/components/ui/badge';
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import type { PrintTemplate } from '@/components/stickers/engine/types';
const props = defineProps<{
    row: PrintTemplate;
    canCreate: boolean;
    canEdit: boolean;
    canDelete: boolean;
}>();
defineEmits<{ edit: []; remove: []; action: [key: string] }>();
const actions = computed(() => [
    ...(props.canEdit
        ? [
              {
                  key: 'palette',
                  label: __('stickers.palette_template'),
                  icon: 'palette',
              },
          ]
        : []),
    ...(props.canCreate
        ? [{ key: 'duplicate', label: __('stickers.duplicate'), icon: 'copy' }]
        : []),
    ...(props.canEdit && !props.row.is_default
        ? [{ key: 'default', label: __('stickers.make_default'), icon: 'star' }]
        : []),
]);
</script>
<template>
    <article
        class="flex min-w-0 flex-col gap-3 rounded-xl border border-border bg-card p-4 shadow-sm"
    >
        <div class="flex items-start gap-3">
            <span
                class="flex size-12 shrink-0 items-center justify-center rounded-lg bg-brand-tint/10 text-brand"
                ><DynamicIcon name="printer" class="size-6"
            /></span>
            <div class="min-w-0 flex-1">
                <h3 class="font-semibold break-words">{{ row.name }}</h3>
                <p
                    v-if="row.description"
                    class="mt-1 text-sm break-words text-muted-foreground"
                >
                    {{ row.description }}
                </p>
            </div>
            <DirectoryRowActions
                :name="row.name"
                :editable="canEdit && !row.is_system"
                :deletable="canDelete && !row.is_system"
                :additional-actions="actions"
                responsive
                @edit="$emit('edit')"
                @remove="$emit('remove')"
                @action="$emit('action', $event)"
            />
        </div>
        <div class="flex flex-wrap gap-1.5">
            <Badge variant="outline">{{
                __('stickers.' + row.printer_type)
            }}</Badge
            ><Badge v-if="row.is_default">{{ __('stickers.default') }}</Badge
            ><Badge v-if="row.is_system" variant="secondary">{{
                __('stickers.system')
            }}</Badge
            ><Badge
                v-for="type in row.entity_types"
                :key="type"
                variant="outline"
                >{{
                    __(
                        type === 'all'
                            ? 'stickers.all'
                            : 'stickers.entity_' + type,
                    )
                }}</Badge
            >
        </div>
        <div class="space-y-1 border-t pt-2 text-sm">
            <div
                v-for="part in row.items_config"
                :key="part.id"
                class="flex items-center justify-between gap-2"
            >
                <span class="min-w-0 break-words"
                    >{{ part.label || __('stickers.' + part.variant) }} ·
                    {{ __('stickers.' + part.size) }}</span
                ><Badge variant="secondary">× {{ part.copies }}</Badge>
            </div>
        </div>
    </article>
</template>
