<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { __ } from '@/composables/useTranslation';
import type { BundleDetail, ItemRow } from '@/types/items';
import ItemBundleInstances from './ItemBundleInstances.vue';
import ItemBundleRecipeDialog from './ItemBundleRecipeDialog.vue';
import ItemBundleMovementDialog from './ItemBundleMovementDialog.vue';
import type { BundleOperation } from './bundleMovement';

const props = defineProps<{
    organization: { id: number; name: string };
    record: ItemRow;
    bundle: BundleDetail;
    editable: boolean;
    canManageSerials: boolean;
}>();

const recipeOpen = ref(false);
const movementOpen = ref(false);
const operation = ref<BundleOperation>('assemble');
const canConfigure = computed(
    () =>
        props.editable &&
        (props.bundle.mode === 'virtual' ||
            Number(props.record.quantity) === 0),
);
const canMove = computed(
    () =>
        props.editable &&
        props.bundle.mode === 'physical' &&
        (!props.bundle.tracked || props.canManageSerials),
);
function move(action: BundleOperation) {
    operation.value = action;
    movementOpen.value = true;
}
</script>
<template>
    <section
        class="space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <DynamicIcon name="boxes" class="size-5 text-brand" />
                    <h2 class="font-semibold">
                        {{ __('item.bundle_components') }}
                    </h2>
                    <Badge variant="secondary">{{
                        bundle.components.length
                    }}</Badge>
                </div>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ __('item.bundle_' + bundle.mode) }}
                </p>
            </div>
            <Button
                v-if="canConfigure"
                variant="outline"
                size="sm"
                @click="recipeOpen = true"
                ><DynamicIcon name="pencil" />{{
                    __('item.bundle_edit')
                }}</Button
            >
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <Badge variant="outline"
                ><DynamicIcon name="boxes" class="size-4" />{{
                    __('item.bundle_available')
                }}: {{ bundle.available }}</Badge
            ><template v-if="bundle.mode === 'physical'"
                ><Button
                    v-if="canMove"
                    variant="outline"
                    size="sm"
                    :disabled="bundle.assemble_limit === 0"
                    @click="move('assemble')"
                    ><DynamicIcon name="plus" />{{
                        __('item.bundle_assemble')
                    }}
                    ({{ bundle.assemble_limit }})</Button
                ><Button
                    v-if="canMove"
                    variant="outline"
                    size="sm"
                    :disabled="bundle.disassemble_limit === 0"
                    @click="move('disassemble')"
                    ><DynamicIcon name="minus" />{{
                        __('item.bundle_disassemble')
                    }}
                    ({{ bundle.disassemble_limit }})</Button
                ></template
            >
        </div>
        <div v-if="bundle.components.length" class="divide-y divide-border">
            <div
                v-for="component in bundle.components"
                :key="component.item_id"
                class="flex items-center gap-3 py-3 text-sm"
            >
                <span
                    class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-tint/10 text-brand"
                    ><DynamicIcon name="package"
                /></span>
                <div class="min-w-0 flex-1">
                    <Link
                        :href="component.href"
                        class="font-medium hover:text-brand"
                        >{{ component.name }}</Link
                    >
                    <p class="text-xs text-muted-foreground">
                        {{ __('item.quantity') }}: {{ component.stock }}
                    </p>
                </div>
                <Badge variant="outline" class="tabular-nums"
                    >×{{ component.quantity }}</Badge
                >
            </div>
        </div>
        <p v-else class="text-sm text-muted-foreground">
            {{ __('item.bundle_empty') }}
        </p>
        <p class="text-xs text-muted-foreground">
            {{ __('item.bundle_' + bundle.mode + '_hint') }}
        </p>
        <ItemBundleInstances :bundle="bundle" />
        <ItemBundleRecipeDialog
            v-model:open="recipeOpen"
            :organization-id="organization.id"
            :item-id="record.id"
            :item-name="record.name"
            :bundle="bundle"
            :allowed="canConfigure"
        />
        <ItemBundleMovementDialog
            v-model:open="movementOpen"
            :organization-id="organization.id"
            :item-id="record.id"
            :item-name="record.name"
            :bundle="bundle"
            :operation="operation"
            :allowed="canMove"
        />
    </section>
</template>
