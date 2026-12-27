<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import DynamicIcon from '@/components/DynamicIcon.vue';
import FormDialog from '@/components/forms/FormDialog.vue';
import InputField from '@/components/forms/InputField.vue';
import SchemaSelectField from '@/components/forms/SchemaSelectField.vue';
import SchemaMultiSelectField from '@/components/forms/SchemaMultiSelectField.vue';
import { __ } from '@/composables/useTranslation';
import { saveVariantGroup, show } from '@/routes/items';
import type { SchemaField } from '@/types/form-schema';
import type {
    ItemRow,
    VariantGroup,
    VariantGroupOption,
    VariantAxis,
} from '@/types/items';

const props = defineProps<{
    organization: { id: number; name: string };
    record: ItemRow;
    group: VariantGroup | null;
    groups: VariantGroupOption[];
    axes: VariantAxis[];
    editable: boolean;
}>();
const open = ref(false);
const action = ref<'create' | 'attach' | 'edit' | 'detach'>('create');
const form = useForm<{
    group_id: number | null;
    name: string;
    axis_ids: number[];
}>({ group_id: null, name: '', axis_ids: [] });
const url = computed(() =>
    saveVariantGroup.url({
        organization: props.organization.id,
        item: props.record.id,
    }),
);
function field(
    key: string,
    label: string,
    component: string,
    options: SchemaField['options'],
): SchemaField {
    return {
        key,
        label,
        component,
        options,
        order: 0,
        required: true,
        readOnly: false,
        disabled: false,
        translatable: false,
        group: 'general',
        placeholder: null,
        description: null,
        props: {
            searchable: true,
            optionAvatarFallback:
                component === 'select' ? 'layers' : 'sliders-horizontal',
        },
    };
}
const groupField = computed(() =>
    field(
        'group_id',
        __('item.variant_group'),
        'select',
        props.groups
            .filter((group) => group.id !== props.group?.id)
            .map((group) => ({
                value: group.id,
                label: group.name,
                disabled: false,
            })),
    ),
);
const axisField = computed(() =>
    field(
        'axis_ids',
        __('item.variant_axes'),
        'multi-select',
        props.axes.map((axis) => ({
            value: axis.id,
            label: axis.label,
            disabled: false,
        })),
    ),
);
const title = computed(() => __('item.variant_' + action.value));
const errors = computed(() => form.errors as Record<string, string>);
function begin(mode: typeof action.value) {
    action.value = mode;
    form.clearErrors();
    form.group_id = mode === 'edit' ? (props.group?.id ?? null) : null;
    form.name = mode === 'edit' ? (props.group?.name ?? '') : props.record.name;
    form.axis_ids = mode === 'edit' ? [...(props.group?.axis_ids ?? [])] : [];
    open.value = true;
}
function submit() {
    form.transform((data) =>
        action.value === 'detach'
            ? { group_id: null }
            : action.value === 'attach'
              ? { group_id: data.group_id }
              : action.value === 'edit'
                ? data
                : { name: data.name, axis_ids: data.axis_ids },
    ).patch(url.value, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
        },
    });
}
function axisValue(value: unknown) {
    return typeof value === 'boolean'
        ? __(value ? 'item.yes' : 'item.no')
        : String(value ?? '');
}
</script>
<template>
    <section
        class="space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 items-center gap-2">
                <DynamicIcon name="layers" class="size-5 text-brand" />
                <h2 class="font-semibold">{{ __('item.variants') }}</h2>
                <Badge v-if="group" variant="secondary">{{
                    group.variants.length
                }}</Badge>
            </div>
            <div v-if="editable" class="flex flex-wrap gap-2">
                <Button
                    v-if="group"
                    variant="outline"
                    size="sm"
                    @click="begin('edit')"
                    ><DynamicIcon name="pencil" />{{
                        __('item.variant_edit')
                    }}</Button
                >
                <Button
                    v-if="group"
                    variant="ghost"
                    size="sm"
                    @click="begin('detach')"
                    ><DynamicIcon name="unlink" />{{
                        __('item.variant_detach')
                    }}</Button
                >
                <Button
                    v-if="!group && axes.length"
                    variant="outline"
                    size="sm"
                    @click="begin('create')"
                    ><DynamicIcon name="plus" />{{
                        __('item.variant_create')
                    }}</Button
                >
                <Button
                    v-if="!group && groups.length"
                    variant="outline"
                    size="sm"
                    @click="begin('attach')"
                    ><DynamicIcon name="link" />{{
                        __('item.variant_attach')
                    }}</Button
                >
            </div>
        </div>
        <template v-if="group">
            <div>
                <h3 class="font-medium">{{ group.name }}</h3>
                <div class="mt-2 flex flex-wrap gap-2">
                    <Badge
                        v-for="axis in group.axes"
                        :key="axis.id"
                        variant="outline"
                        >{{ axis.label }}</Badge
                    >
                </div>
            </div>
            <div class="grid gap-2 sm:grid-cols-2">
                <Link
                    v-for="variant in group.variants"
                    :key="variant.id"
                    :href="
                        show.url({
                            organization: organization.id,
                            item: variant.id,
                        })
                    "
                    class="rounded-lg border border-border p-3 text-sm hover:border-brand-tint"
                    :class="{
                        'border-brand-tint bg-brand-tint/10':
                            variant.id === record.id,
                    }"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="min-w-0 font-medium break-words">{{
                            variant.name
                        }}</span
                        ><DynamicIcon
                            v-if="variant.id === record.id"
                            name="check"
                            class="size-4 shrink-0 text-brand"
                        />
                    </div>
                    <div class="mt-2 flex flex-wrap gap-1">
                        <Badge
                            v-for="axis in group.axes"
                            :key="axis.id"
                            variant="secondary"
                            >{{ axis.label }}:
                            {{
                                variant.displayValues?.[axis.code] ??
                                axisValue(variant.values[axis.code])
                            }}</Badge
                        >
                    </div>
                </Link>
            </div>
        </template>
        <p v-else class="text-sm text-muted-foreground">
            {{ __('item.variant_empty') }}
        </p>
        <FormDialog
            v-model:open="open"
            :title="title"
            :description="record.name"
            icon="layers"
            :cancel-label="__('access.cancel')"
            :submit-label="
                action === 'detach'
                    ? __('item.variant_detach')
                    : __('access.save')
            "
            :busy="form.processing"
            :submit-disabled="
                action === 'attach'
                    ? !form.group_id
                    : action === 'create' || action === 'edit'
                      ? !form.name.trim() || !form.axis_ids.length
                      : false
            "
            @submit="submit"
        >
            <template v-if="action === 'create' || action === 'edit'">
                <InputField
                    id="variant-group-name"
                    v-model="form.name"
                    :label="__('item.variant_group_name')"
                    required
                    maxlength="255"
                    :error="errors.name"
                />
                <SchemaMultiSelectField
                    id="variant-axis-picker"
                    :field="axisField"
                    :model-value="form.axis_ids"
                    @update:model-value="form.axis_ids = $event.map(Number)"
                    :error="errors.axis_ids"
                    :disabled="form.processing"
                />
                <p class="text-sm text-muted-foreground">
                    {{ __('item.variant_axes_hint') }}
                </p>
            </template>
            <SchemaSelectField
                v-else-if="action === 'attach'"
                id="variant-group-picker"
                :field="groupField"
                :model-value="form.group_id"
                @update:model-value="
                    form.group_id = $event == null ? null : Number($event)
                "
                :error="errors.group_id"
                :disabled="form.processing"
            />
            <p v-else class="text-sm text-muted-foreground">
                {{ __('item.variant_detach_hint') }}
            </p>
            <p
                v-for="(message, key) in errors"
                :key="key"
                v-show="!['name', 'axis_ids', 'group_id'].includes(key)"
                class="text-sm text-error-text"
                role="alert"
            >
                {{ message }}
            </p>
        </FormDialog>
    </section>
</template>
