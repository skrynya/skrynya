<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import FormDialog from '@/components/forms/FormDialog.vue';
import InputField from '@/components/forms/InputField.vue';
import { Button } from '@/components/ui/button';
import DynamicIcon from '@/components/DynamicIcon.vue';
import StickerPaletteEditor from '@/components/stickers/StickerPaletteEditor.vue';
import {
    validStickerPalette,
    type StickerPalette,
} from '@/components/stickers/stickerPalette';
import StickerSettingsFields from '@/components/stickers/StickerSettingsFields.vue';
import {
    defaultSettings,
    templateSettings,
    normalizeParts,
    sizes,
    variants,
    qrCounts,
} from '@/components/stickers/stickerSettings';
import type {
    PrintTemplate,
    PrintTemplateItemConfig,
} from '@/components/stickers/engine/types';
import { stickerTypes } from '@/types/stickers';
import { store, update } from '@/routes/print-templates';
import { __ } from '@/composables/useTranslation';
const props = defineProps<{
    organizationId: number;
    template: PrintTemplate | null;
    palette: StickerPalette;
}>();
const open = defineModel<boolean>('open', { required: true });
const settings = ref(defaultSettings());
const makePart = (): PrintTemplateItemConfig => ({
    id: globalThis.crypto?.randomUUID?.() ?? String(Date.now() + Math.random()),
    label: '',
    variant: 'basic',
    size: 'medium',
    qr_count: '24',
    copies: 1,
    barcode_type: 'qr',
});
const form = useForm({
    name: '',
    description: '',
    entity_types: ['all'] as string[],
    is_default: false,
    items_config: [makePart()] as PrintTemplateItemConfig[],
});
watch(
    [open, () => props.template?.id],
    ([visible]) => {
        if (!visible) return;
        const t = props.template;
        settings.value = t ? templateSettings(t) : defaultSettings();
        Object.assign(form, {
            name: t?.name ?? '',
            description: t?.description ?? '',
            entity_types: t?.entity_types?.length
                ? [...t.entity_types]
                : ['all'],
            is_default: t?.is_default ?? false,
            items_config: t ? normalizeParts(t, settings.value) : [makePart()],
        });
        form.clearErrors();
    },
    { immediate: true },
);
const canSubmit = computed(
    () =>
        validStickerPalette(settings.value.accent_colors) &&
        form.name.trim() &&
        form.entity_types.length &&
        form.items_config.length &&
        form.items_config.every(
            (p) =>
                Number.isInteger(p.copies) && p.copies >= 1 && p.copies <= 50,
        ),
);
function toggleType(type: string) {
    if (type === 'all') {
        form.entity_types = ['all'];
        return;
    }
    const next = form.entity_types.filter((t) => t !== 'all');
    form.entity_types = next.includes(type)
        ? next.filter((t) => t !== type)
        : [...next, type];
    if (!form.entity_types.length) form.entity_types = ['all'];
}
function submit() {
    if (!canSubmit.value || form.processing) return;
    const s = settings.value;
    form.transform((data) => ({
        ...data,
        printer_type: s.printer_type,
        sheet_template: s.sheet_template,
        thermal_roll_size: s.thermal_roll_size,
        color_schema: s.color_schema,
        barcode_type: s.barcode_type,
        options: {
            show_ean: s.show_ean,
            show_image: s.show_image,
            image_position: s.image_position,
            image_print_target: s.image_print_target,
            custom_footer_note: s.custom_footer_note,
            visible_fields: s.visible_fields,
            auto_fill_sheet: s.auto_fill_sheet,
            accent_colors: s.accent_colors,
        },
        items_config: data.items_config.map((p) => ({
            ...p,
            size:
                s.printer_type === 'thermal'
                    ? 'thermal'
                    : p.size === 'thermal'
                      ? 'medium'
                      : p.size,
            qr_count:
                s.printer_type === 'thermal'
                    ? 'thermal'
                    : p.qr_count === 'thermal'
                      ? '24'
                      : p.qr_count,
        })),
    }));
    const callbacks = {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    };
    if (props.template)
        form.patch(
            update.url({
                organization: props.organizationId,
                template: Number(props.template.id),
            }),
            callbacks,
        );
    else form.post(store.url(props.organizationId), callbacks);
}
</script>
<template>
    <FormDialog
        v-model:open="open"
        :title="
            __(template ? 'stickers.edit_template' : 'stickers.create_template')
        "
        :description="__('stickers.template_subtitle')"
        icon="printer"
        :cancel-label="__('access.cancel')"
        :submit-label="__('access.save')"
        :submit-disabled="!canSubmit"
        :busy="form.processing"
        wide
        @submit="submit"
    >
        <InputField
            id="print-template-name"
            :label="__('stickers.template_name')"
            :model-value="form.name"
            :error="form.errors.name"
            required
            @update:model-value="form.name = String($event)"
        />
        <InputField
            id="print-template-description"
            :label="__('stickers.description')"
            :model-value="form.description"
            @update:model-value="form.description = String($event)"
        />
        <div class="space-y-2">
            <p class="text-sm font-medium">{{ __('stickers.entity_types') }}</p>
            <div class="flex flex-wrap gap-1.5">
                <Button
                    v-for="type in ['all', ...stickerTypes]"
                    :key="type"
                    type="button"
                    size="sm"
                    :variant="
                        form.entity_types.includes(type) ? 'default' : 'outline'
                    "
                    :aria-pressed="form.entity_types.includes(type)"
                    @click="toggleType(type)"
                    >{{
                        __(
                            type === 'all'
                                ? 'stickers.all'
                                : 'stickers.entity_' + type,
                        )
                    }}</Button
                >
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm"
            ><input
                v-model="form.is_default"
                type="checkbox"
                class="accent-brand"
            />{{ __('stickers.default') }}</label
        >
        <StickerSettingsFields v-model="settings" />
        <details class="rounded-lg border p-3">
            <summary class="cursor-pointer text-sm font-medium">
                {{ __('stickers.palette_template') }}
            </summary>
            <p class="my-3 text-sm text-muted-foreground">
                {{ __('stickers.palette_template_description') }}
            </p>
            <StickerPaletteEditor
                id="template-sticker-palette"
                v-model="settings.accent_colors"
                :fallback="palette"
                inherit
                :disabled="form.processing"
                :errors="
                    Object.fromEntries(
                        Object.entries(form.errors)
                            .filter(([key]) =>
                                key.startsWith('options.accent_colors.'),
                            )
                            .map(([key, value]) => [key.slice(22), value]),
                    )
                "
            />
        </details>
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold">{{ __('stickers.parts') }}</h3>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    :disabled="form.items_config.length >= 12"
                    @click="form.items_config.push(makePart())"
                    ><DynamicIcon name="plus" />{{
                        __('stickers.add_part')
                    }}</Button
                >
            </div>
            <div
                v-for="(part, index) in form.items_config"
                :key="part.id"
                class="space-y-3 rounded-lg border p-3"
            >
                <div class="flex items-start gap-2">
                    <div class="min-w-0 flex-1">
                        <InputField
                            :id="'part-label-' + index"
                            :label="__('stickers.part_label')"
                            :model-value="part.label ?? ''"
                            @update:model-value="part.label = String($event)"
                        />
                    </div>
                    <Button
                        type="button"
                        size="icon-sm"
                        variant="ghost"
                        :disabled="form.items_config.length === 1"
                        :aria-label="__('access.delete')"
                        @click="form.items_config.splice(index, 1)"
                        ><DynamicIcon name="trash-2"
                    /></Button>
                </div>
                <div class="grid grid-cols-2 gap-2 text-sm">
                    <label
                        >{{ __('stickers.variant')
                        }}<select
                            v-model="part.variant"
                            class="mt-1 w-full rounded-lg border bg-card px-2 py-1.5"
                        >
                            <option
                                v-for="value in variants"
                                :key="value"
                                :value="value"
                            >
                                {{ __('stickers.' + value) }}
                            </option>
                        </select></label
                    >
                    <label
                        v-if="
                            settings.printer_type !== 'thermal' &&
                            part.variant !== 'qr_only'
                        "
                        >{{ __('stickers.size')
                        }}<select
                            v-model="part.size"
                            class="mt-1 w-full rounded-lg border bg-card px-2 py-1.5"
                        >
                            <option
                                v-for="value in sizes"
                                :key="value"
                                :value="value"
                            >
                                {{ __('stickers.' + value) }}
                            </option>
                        </select></label
                    >
                    <label
                        v-if="
                            settings.printer_type !== 'thermal' &&
                            part.variant === 'qr_only'
                        "
                        >{{ __('stickers.qr_count')
                        }}<select
                            v-model="part.qr_count"
                            class="mt-1 w-full rounded-lg border bg-card px-2 py-1.5"
                        >
                            <option
                                v-for="value in qrCounts"
                                :key="value"
                                :value="value"
                            >
                                {{ value }}
                            </option>
                        </select></label
                    >
                    <label
                        >{{ __('stickers.copies')
                        }}<input
                            v-model.number="part.copies"
                            type="number"
                            min="1"
                            max="50"
                            class="mt-1 w-full rounded-lg border bg-card px-2 py-1.5"
                    /></label>
                    <label v-if="part.variant !== 'qr_only'"
                        >{{ __('stickers.barcode_type')
                        }}<select
                            v-model="part.barcode_type"
                            class="mt-1 w-full rounded-lg border bg-card px-2 py-1.5"
                        >
                            <option
                                v-for="value in ['qr', 'code128', 'both']"
                                :key="value"
                                :value="value"
                            >
                                {{ __('stickers.' + value) }}
                            </option>
                        </select></label
                    >
                </div>
            </div>
        </div>
        <p
            v-for="(error, key) in form.errors"
            :key="key"
            class="text-sm text-error-text"
            role="alert"
        >
            {{ error }}
        </p>
    </FormDialog>
</template>
