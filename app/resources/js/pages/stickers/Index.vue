<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import DirectoryLayout from '@/components/directory/DirectoryLayout.vue';
import StickerSelectionPanel from '@/components/stickers/StickerSelectionPanel.vue';
import StickerJobSettingsPanel from '@/components/stickers/StickerJobSettingsPanel.vue';
import StickerPrintPreview from '@/components/stickers/StickerPrintPreview.vue';
import { useStickerJob } from '@/components/stickers/useStickerJob';
import { organization as templateIndex } from '@/routes/print-templates';
import { __ } from '@/composables/useTranslation';
import type { StickerPalette } from '@/components/stickers/stickerPalette';
import type { PrintTemplate } from '@/components/stickers/engine/types';
import type { StickerType } from '@/types/stickers';
const props = defineProps<{
    organization: { id: number; name: string };
    palette: StickerPalette;
    types: StickerType[];
    templates: PrintTemplate[];
    canViewTemplates?: boolean;
}>();
const {
    queue,
    search,
    type,
    searchLoading,
    searchFailed,
    options,
    selected,
    preparing,
    failed,
    revision,
    settings,
    templateId,
    chooseTemplate,
    compatibleTemplates,
    setCopies,
    expanded,
    plan,
    payload,
    tooMany,
    invalidBarcode,
    qr,
} = useStickerJob(props);
</script>
<template>
    <Head :title="__('stickers.title')" />
    <DirectoryLayout
        :title="__('stickers.title')"
        :description="__('stickers.subtitle') + ' · ' + organization.name"
    >
        <template #actions
            ><Button v-if="canViewTemplates" as-child variant="outline"
                ><Link :href="templateIndex.url(organization.id)"
                    ><DynamicIcon name="layers" />{{
                        __('stickers.templates')
                    }}</Link
                ></Button
            ></template
        >
        <div
            class="grid items-start gap-4 xl:grid-cols-[minmax(16rem,0.8fr)_minmax(0,1.6fr)]"
        >
            <StickerSelectionPanel
                v-model:search="search"
                v-model:type="type"
                :types="types"
                :options="options"
                :selected="selected"
                :loading="searchLoading"
                :failed="searchFailed"
                @toggle="queue.toggle"
                @remove="queue.remove"
                @clear="queue.clear"
                @copies="setCopies"
            />
            <div class="space-y-4">
                <StickerJobSettingsPanel
                    v-model="settings"
                    :has-templates="templates.length > 0"
                    :template-id="templateId"
                    :compatible-templates="compatibleTemplates"
                    @choose-template="chooseTemplate"
                />
                <StickerPrintPreview
                    :payload="payload"
                    :plan="plan"
                    :items="expanded"
                    :settings="settings"
                    :qr="qr"
                    :loading="preparing"
                    :failed="failed"
                    :too-many="tooMany"
                    :invalid-barcode="invalidBarcode"
                    @refresh="revision++"
                />
            </div>
        </div>
    </DirectoryLayout>
</template>
