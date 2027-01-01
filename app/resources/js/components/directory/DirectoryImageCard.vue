<script setup lang="ts">
import DirectoryCardCheckbox from './DirectoryCardCheckbox.vue';

// An omitted Boolean prop would otherwise be cast to false by Vue.
withDefaults(
    defineProps<{
        active?: boolean;
        selectable?: boolean;
        selected?: boolean;
        selectBusy?: boolean;
        selectionName?: string;
    }>(),
    { active: undefined },
);
defineEmits<{ select: [] }>();
</script>

<template>
    <article
        class="entity-state-surface @container relative min-w-0 overflow-hidden rounded-xl border shadow-xs"
        :class="selected ? 'border-brand! ring-1 ring-brand/30' : ''"
        :data-entity-active="active"
    >
        <DirectoryCardCheckbox
            v-if="selectable && $slots.cover"
            :name="selectionName ?? ''"
            :selected="selected"
            :disabled="selectBusy"
            class="absolute top-2 left-2"
            @select="$emit('select')"
        />
        <div v-if="$slots.cover" class="entity-state-media">
            <slot name="cover" />
        </div>
        <div
            class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-start gap-3 p-4 @min-[36rem]:gap-y-2"
            :class="$slots.cover ? 'gap-y-2 pt-2' : ''"
        >
            <div
                class="col-start-1 row-start-1 @min-[36rem]:row-span-2"
                :class="
                    $slots.cover
                        ? 'relative z-10 -mt-10 rounded-xl bg-card shadow-sm ring-4 ring-card'
                        : ''
                "
            >
                <div
                    :class="
                        selectable && !$slots.cover
                            ? 'flex flex-col items-start gap-2 @min-[36rem]:flex-row'
                            : ''
                    "
                >
                    <DirectoryCardCheckbox
                        v-if="selectable && !$slots.cover"
                        :name="selectionName ?? ''"
                        :selected="selected"
                        :disabled="selectBusy"
                        @select="$emit('select')"
                    />
                    <div class="entity-state-media"><slot name="avatar" /></div>
                </div>
            </div>
            <div
                class="col-start-2 row-start-1 min-w-0 @min-[36rem]:self-start"
                :class="$slots.cover ? 'self-start' : 'self-center'"
            >
                <slot name="title" />
            </div>
            <div
                v-if="$slots.actions"
                class="col-start-3 row-start-1 self-center @min-[36rem]:self-start"
            >
                <slot name="actions" />
            </div>
            <div
                class="col-span-full row-start-2 min-w-0 space-y-2 @min-[36rem]:col-span-2 @min-[36rem]:col-start-2"
            >
                <slot />
            </div>
        </div>
    </article>
</template>
