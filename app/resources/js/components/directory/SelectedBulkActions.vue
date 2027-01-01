<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { __ } from '@/composables/useTranslation';
import DirectoryBulkDialog from './DirectoryBulkDialog.vue';
import { bulkFields, type BulkOperations } from './bulkOperations';

const props = defineProps<{
    config: BulkOperations;
    ids: number[];
    busy?: boolean;
}>();
const emit = defineEmits<{ success: [removing: boolean] }>();
const open = ref(false);
const removing = ref(false);
const canEdit = computed(() => bulkFields(props.config).length > 0);
const disabled = computed(
    () => props.busy || !props.ids.length || props.ids.length > 100,
);
function show(remove: boolean) {
    if (disabled.value) return;
    removing.value = remove;
    open.value = true;
}
watch(
    () => props.config.organizationId,
    () => {
        open.value = false;
    },
);
</script>
<template>
    <template v-if="canEdit || config.canDelete">
        <DropdownMenu>
            <DropdownMenuTrigger as-child>
                <Button type="button" variant="outline" :disabled="disabled">
                    <DynamicIcon name="list-checks" />{{
                        __('bulk_operations.select')
                    }}
                    <DynamicIcon name="chevron-down" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem v-if="canEdit" @select="show(false)">
                    <DynamicIcon name="pencil" />{{
                        __('bulk_operations.edit')
                    }}
                </DropdownMenuItem>
                <DropdownMenuItem
                    v-if="config.canDelete"
                    class="text-error-text"
                    @select="show(true)"
                >
                    <DynamicIcon name="trash-2" />{{
                        __('bulk_operations.delete')
                    }}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
        <span v-if="ids.length > 100" class="text-xs text-muted-foreground">{{
            __('bulk_operations.limit')
        }}</span>
        <DirectoryBulkDialog
            v-model:open="open"
            :config="config"
            :ids="ids"
            :removing="removing"
            @success="emit('success', removing)"
        />
    </template>
</template>
