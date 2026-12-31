<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import ContainerCard from '@/components/containers/ContainerCard.vue';
import DirectoryPagination from '@/components/directory/DirectoryPagination.vue';
import DeleteConfirmationDialog from '@/components/forms/DeleteConfirmationDialog.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Button } from '@/components/ui/button';
import { __ } from '@/composables/useTranslation';
import { removeContainer } from '@/routes/equipments/shelves';
import type { ShelfRoute } from '@/types/shelves';
import type { EntityDirectoryData } from '@/types/entity-pages';
import type { ContainerRow } from '@/types/containers';
import ShelfChoiceDialog from './ShelfChoiceDialog.vue';
const props = defineProps<{
    target: ShelfRoute;
    shelfName: string;
    containers: EntityDirectoryData<ContainerRow>;
    canManage: boolean;
}>();
const pickOpen = ref(false);
const removeOpen = ref(false);
const pending = ref<ContainerRow | null>(null);
const removeUrl = computed(() =>
    pending.value
        ? removeContainer.url({ ...props.target, container: pending.value.id })
        : '',
);
const definition = {
    titleKey: 'equipment.remove_shelf_container',
    descriptionKey: 'equipment.remove_shelf_container_confirm',
    noticeKeys: [],
    icon: 'log-out',
    confirmLabelKey: 'equipment.remove_shelf_container',
    cancelLabelKey: 'access.cancel',
    passwordLabelKey: null,
};
function remove(row: ContainerRow) {
    pending.value = row;
    removeOpen.value = true;
}
watch(
    () => props.target,
    () => {
        pickOpen.value = false;
        removeOpen.value = false;
        pending.value = null;
    },
);
</script>
<template>
    <section class="@container space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold">{{ __('container.title') }}</h2>
            <Button
                v-if="canManage"
                variant="outline"
                size="sm"
                @click="pickOpen = true"
                ><DynamicIcon name="plus" />{{
                    __('equipment.add_shelf_container')
                }}</Button
            >
        </div>
        <p
            v-if="!containers.data.length"
            class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
            {{ __('equipment.no_contents') }}
        </p>
        <div
            v-else
            class="grid grid-cols-1 gap-4 @min-[32rem]:grid-cols-2 @min-[54rem]:grid-cols-3"
        >
            <ContainerCard
                v-for="row in containers.data"
                :key="row.id"
                :row="row"
            >
                <template #actions>
                    <Button
                        v-if="canManage"
                        size="icon-sm"
                        variant="outline"
                        :aria-label="__('equipment.remove_shelf_container')"
                        :title="__('equipment.remove_shelf_container')"
                        @click="remove(row)"
                        ><DynamicIcon name="log-out"
                    /></Button>
                </template>
            </ContainerCard>
        </div>
        <DirectoryPagination :page="containers" preserve-scroll />
    </section>
    <ShelfChoiceDialog
        v-if="canManage"
        v-model:open="pickOpen"
        :target="target"
        kind="container"
        :shelf-name="shelfName"
    />
    <DeleteConfirmationDialog
        v-if="canManage && pending"
        :key="pending.id"
        v-model:open="removeOpen"
        :definition="definition"
        :name="pending.name"
        :url="removeUrl"
    />
</template>
