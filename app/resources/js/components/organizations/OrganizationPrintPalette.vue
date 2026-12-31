<script setup lang="ts">
import { computed, ref } from 'vue';
import DetailListHeader from '@/components/directory/DetailListHeader.vue';
import DynamicIcon from '@/components/DynamicIcon.vue';
import StickerPaletteForm from '@/components/stickers/StickerPaletteForm.vue';
import {
    resolveStickerPalette,
    type StickerPaletteEditorData,
} from '@/components/stickers/stickerPalette';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { __ } from '@/composables/useTranslation';
import { update } from '@/routes/organizations/print-palette';
import { stickerTypes } from '@/types/stickers';

const props = defineProps<{
    organizationId: number;
    palette: StickerPaletteEditorData;
}>();
const open = ref(false);
const effective = computed(() =>
    resolveStickerPalette(props.palette.fallback, props.palette.overrides),
);
</script>
<template>
    <Collapsible v-model:open="open" as="section" class="min-w-0">
        <DetailListHeader
            :title="__('stickers.palette_organization')"
            icon="palette"
            aligned
        >
            <template #actions>
                <CollapsibleTrigger as-child>
                    <Button type="button" variant="outline" size="sm">
                        <DynamicIcon
                            :name="open ? 'chevron-up' : 'pencil'"
                            class="size-4"
                        />
                        {{
                            __(
                                open
                                    ? 'stickers.palette_collapse'
                                    : 'access.edit',
                            )
                        }}
                    </Button>
                </CollapsibleTrigger>
            </template>
        </DetailListHeader>
        <div class="rounded-xl border border-border bg-card p-4 shadow-xs">
            <p class="text-sm text-muted-foreground">
                {{ __('stickers.palette_organization_description') }}
            </p>
            <div v-if="!open" class="mt-3 flex flex-wrap gap-2">
                <Badge
                    v-for="type in stickerTypes"
                    :key="type"
                    variant="outline"
                    class="gap-1.5"
                >
                    <span
                        aria-hidden="true"
                        class="size-3 shrink-0 rounded-full border border-border"
                        :style="{ backgroundColor: effective[type] }"
                    />
                    {{ __('stickers.entity_' + type) }}
                </Badge>
            </div>
            <CollapsibleContent force-mount v-show="open" class="mt-4">
                <StickerPaletteForm
                    id="organization-sticker-palette"
                    :palette="palette"
                    :url="update.url(organizationId)"
                    :can-edit="true"
                    scope="organization"
                    embedded
                />
            </CollapsibleContent>
        </div>
    </Collapsible>
</template>
