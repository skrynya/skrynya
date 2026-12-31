<script setup lang="ts">
import { computed } from 'vue';
import { __ } from '@/composables/useTranslation';
import InputField from '@/components/forms/InputField.vue';
import {
    sheets,
    rolls,
    variants,
    sizes,
    qrCounts,
    type PrintSettings,
} from './stickerSettings';
const props = defineProps<{ job?: boolean; manual?: boolean }>();
const settings = defineModel<PrintSettings>({ required: true });
const thermal = computed(() => settings.value.printer_type === 'thermal');
const groups = computed(() => [
    {
        key: 'printer_type',
        label: 'printer_type',
        options: ['standard', 'thermal'],
    },
    ...(thermal.value
        ? [{ key: 'thermal_roll_size', label: 'roll', options: [...rolls] }]
        : [
              {
                  key: 'sheet_template',
                  label: 'sheet',
                  options: sheets.map((s) => s.id),
              },
          ]),
    ...(props.manual
        ? [
              { key: 'variant', label: 'variant', options: [...variants] },
              ...(!thermal.value && settings.value.variant !== 'qr_only'
                  ? [{ key: 'size', label: 'size', options: [...sizes] }]
                  : []),
              ...(!thermal.value && settings.value.variant === 'qr_only'
                  ? [
                        {
                            key: 'qr_count',
                            label: 'qr_count',
                            options: [...qrCounts],
                        },
                    ]
                  : []),
          ]
        : []),
    {
        key: 'barcode_type',
        label: 'barcode_type',
        options: ['qr', 'code128', 'both'],
    },
    {
        key: 'color_schema',
        label: 'color_schema',
        options: ['type_colored', 'monochrome'],
    },
    ...(settings.value.show_image
        ? [
              {
                  key: 'image_position',
                  label: 'image_position',
                  options: ['left', 'right', 'top'],
              },
              {
                  key: 'image_print_target',
                  label: 'image_print_target',
                  options: ['both', 'model', 'items'],
              },
          ]
        : []),
]);
function label(value: string, key: string) {
    if (key === 'sheet_template')
        return __(
            sheets.find((s) => s.id === value)?.nameKey ?? 'stickers.sheet',
        );
    if (key === 'thermal_roll_size')
        return value === '105' ? '105 mm' : value.replace('x', ' × ') + ' mm';
    if (key === 'qr_count') return value;
    if (key === 'image_print_target' && value === 'both')
        return __('stickers.image_target_both');
    return __('stickers.' + value);
}
function set(key: string, value: string) {
    settings.value = { ...settings.value, [key]: value };
}
</script>
<template>
    <div class="grid gap-3 sm:grid-cols-2">
        <label
            v-for="group in groups"
            :key="group.key"
            class="min-w-0 space-y-1 text-sm"
        >
            <span class="block font-medium">{{
                __('stickers.' + group.label)
            }}</span>
            <select
                :value="settings[group.key as keyof PrintSettings]"
                class="w-full rounded-lg border bg-card px-3 py-2 text-sm"
                @change="
                    set(group.key, ($event.target as HTMLSelectElement).value)
                "
            >
                <option
                    v-for="option in group.options"
                    :key="option"
                    :value="option"
                >
                    {{ label(option, group.key) }}
                </option>
            </select>
        </label>
        <label v-if="job && !thermal" class="space-y-1 text-sm">
            <span class="block font-medium">{{
                __('stickers.start_offset')
            }}</span>
            <input
                v-model.number="settings.start_offset"
                class="w-full rounded-lg border bg-card px-3 py-2"
                type="number"
                min="0"
                max="69"
            />
        </label>
        <label v-if="job && thermal" class="space-y-1 text-sm">
            <span class="block font-medium">{{ __('stickers.dpi') }}</span>
            <select
                v-model.number="settings.dpi"
                class="w-full rounded-lg border bg-card px-3 py-2"
            >
                <option :value="203">203</option>
                <option :value="300">300</option>
            </select>
        </label>
        <label class="flex items-center gap-2 text-sm"
            ><input
                v-model="settings.show_ean"
                type="checkbox"
                class="accent-brand"
            />{{ __('stickers.show_ean') }}</label
        >
        <label class="flex items-center gap-2 text-sm"
            ><input
                v-model="settings.show_image"
                type="checkbox"
                class="accent-brand"
            />{{ __('stickers.show_image') }}</label
        >
        <label v-if="job" class="flex items-center gap-2 text-sm"
            ><input
                v-model="settings.include_logo"
                type="checkbox"
                class="accent-brand"
            />{{ __('stickers.include_logo') }}</label
        >
        <label v-if="!thermal" class="flex items-center gap-2 text-sm"
            ><input
                v-model="settings.auto_fill_sheet"
                type="checkbox"
                class="accent-brand"
            />{{ __('stickers.autofill') }}</label
        >
        <div v-if="job && !thermal" class="sm:col-span-2">
            <InputField
                id="label-skipped-slots"
                :label="__('stickers.skipped_slots')"
                :model-value="settings.skipped_slots"
                @update:model-value="
                    settings.skipped_slots = String($event).slice(0, 200)
                "
            />
            <p class="mt-1 text-xs text-muted-foreground">
                {{ __('stickers.skipped_slots_hint') }}
            </p>
        </div>
        <details class="rounded-lg border p-3 sm:col-span-2">
            <summary class="cursor-pointer text-sm font-medium">
                {{ __('stickers.visible_fields') }}
            </summary>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <label
                    v-for="field in [
                        'title',
                        'code',
                        'quantity',
                        'location',
                        'date',
                        'parent',
                    ] as const"
                    :key="field"
                    class="flex items-center gap-2 text-sm"
                    ><input
                        v-model="settings.visible_fields[field]"
                        type="checkbox"
                        class="accent-brand"
                    />{{ __('stickers.field_' + field) }}</label
                >
            </div>
        </details>
        <div class="sm:col-span-2">
            <InputField
                id="label-footer"
                :label="__('stickers.footer_note')"
                :model-value="settings.custom_footer_note"
                @update:model-value="
                    settings.custom_footer_note = String($event).slice(0, 160)
                "
            />
        </div>
    </div>
</template>
