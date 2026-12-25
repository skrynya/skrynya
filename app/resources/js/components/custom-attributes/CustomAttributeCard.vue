<script setup lang="ts">
import DirectoryImageCard from '@/components/directory/DirectoryImageCard.vue';
import DirectoryRowActions from '@/components/directory/DirectoryRowActions.vue';
import EntityStatusBadge from '@/components/directory/EntityStatusBadge.vue';
import WorkspaceAvatar from '@/components/workspace/WorkspaceAvatar.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import type { CustomAttributeRow } from '@/types/custom-attributes';
defineProps<{
    attribute: CustomAttributeRow;
    canEdit: boolean;
    canDelete: boolean;
}>();
defineEmits<{ edit: []; remove: [] }>();
</script>
<template>
    <DirectoryImageCard :active="attribute.isActive">
        <template #avatar
            ><WorkspaceAvatar
                :icon="attribute.icon"
                fallback="sliders-horizontal"
                large
        /></template>
        <template #title
            ><h3 class="font-semibold break-words text-card-foreground">
                {{ attribute.name }}
            </h3>
            <p class="font-mono text-xs break-all text-muted-foreground">
                {{ attribute.code }}
            </p></template
        >
        <template v-if="canEdit || canDelete" #actions
            ><DirectoryRowActions
                :name="attribute.name"
                :editable="canEdit"
                :deletable="canDelete"
                compact
                responsive
                @edit="$emit('edit')"
                @remove="$emit('remove')"
        /></template>
        <div class="flex flex-wrap gap-1.5">
            <Badge variant="secondary" class="gap-1.5"
                ><DynamicIcon :name="attribute.typeIcon" class="size-3.5" />{{
                    __('custom_attribute.types.' + attribute.type)
                }}</Badge
            >
            <EntityStatusBadge :active="attribute.isActive" />
            <Badge variant="outline">{{
                __(
                    'custom_attribute.' +
                        (attribute.isGlobal ? 'global' : 'scoped'),
                )
            }}</Badge>
            <Badge v-if="attribute.isRequired" variant="outline">{{
                __('custom_attribute.fields.is_required')
            }}</Badge>
            <Badge v-if="attribute.optionCount" variant="outline"
                >{{ __('custom_attribute.fields.options') }}:
                {{ attribute.optionCount }}</Badge
            >
        </div>
        <p
            v-if="attribute.description"
            class="line-clamp-2 text-sm text-muted-foreground"
        >
            {{ attribute.description }}
        </p>
    </DirectoryImageCard>
</template>
