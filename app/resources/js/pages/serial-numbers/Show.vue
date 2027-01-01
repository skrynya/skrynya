<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import EntityDetailsPage from '@/components/directory/EntityDetailsPage.vue';
import EntityInformationGrid from '@/components/directory/EntityInformationGrid.vue';
import { itemAttributeInformationFields } from '@/components/items/itemInformationFields';
import DimensionSummary from '@/components/DimensionSummary.vue';
import SerialDialog from '@/components/serial-numbers/SerialDialog.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import { Badge } from '@/components/ui/badge';
import { __ } from '@/composables/useTranslation';
import { organization as serials } from '@/routes/serial-numbers';
import { show as item } from '@/routes/items';
import type { EntityDetailsConfig } from '@/types/entity-pages';
import type { SerialDetail } from '@/types/serial-numbers';

const props = defineProps<SerialDetail>();
const page = usePage();
const open = ref(
    props.canEdit &&
        new URL(page.url, 'https://local.invalid').searchParams.get('edit') ===
            '1',
);
const removing = ref(false);
const config = computed<EntityDetailsConfig>(() => ({
    title: props.record.serial_number,
    backLabel: __('serial_number.title'),
    backHref: serials.url(props.organization.id),
    hero: {
        image: props.record.image ?? props.record.item.image,
        fallback: 'hash',
        avatarCover: true,
    },
    actions: {
        canEdit: props.canEdit,
        canDelete: props.canDelete && props.record.canRemove,
    },
}));
function show(remove = false) {
    removing.value = remove;
    open.value = true;
}
const attributeFields = computed(() =>
    itemAttributeInformationFields(props.attributes, __),
);
</script>
<template>
    <EntityDetailsPage
        :config="config"
        :print-target="{
            organizationId: organization.id,
            record: { type: 'serial_number', id: record.id },
        }"
        @edit="show()"
        @remove="show(true)"
    >
        <template #before>
            <section
                class="space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5"
            >
                <div class="flex flex-wrap items-center gap-2">
                    <Badge variant="outline" class="gap-1.5"
                        ><DynamicIcon
                            :name="record.statusIcon"
                            class="size-4"
                        />{{ __('item.serial_status.' + record.status) }}</Badge
                    >
                    <Badge
                        v-if="record.location"
                        variant="outline"
                        class="gap-1.5"
                        ><DynamicIcon
                            :name="record.location.icon"
                            class="size-4"
                        />{{ record.location.label }}</Badge
                    >
                </div>
                <div>
                    <span class="text-sm text-muted-foreground"
                        >{{ __('serial_number.item') }}: </span
                    ><Link
                        :href="
                            item.url({
                                organization: organization.id,
                                item: record.item.id,
                            })
                        "
                        class="font-medium text-brand hover:underline"
                        >{{ record.item.name }}</Link
                    >
                </div>
                <div v-if="record.bundleItemId">
                    <Link
                        :href="
                            item.url({
                                organization: organization.id,
                                item: record.bundleItemId,
                            })
                        "
                        class="text-brand hover:underline"
                        >{{ __('item.bundle_instance') }} #{{
                            record.bundleInstanceId
                        }}</Link
                    >
                </div>
                <DimensionSummary :value="record.dimension" />
            </section>
            <section
                v-if="attributes.length"
                class="rounded-xl border border-border bg-card p-4 sm:p-5"
            >
                <h2 class="mb-3 font-semibold">
                    {{ __('serial_number.attributes') }}
                </h2>
                <EntityInformationGrid
                    :fields="attributeFields"
                    class="sm:grid-cols-2"
                />
            </section>
        </template>
        <template #dialogs
            ><SerialDialog
                v-model:open="open"
                :context="props"
                :row="record"
                :removing="removing"
        /></template>
    </EntityDetailsPage>
</template>
