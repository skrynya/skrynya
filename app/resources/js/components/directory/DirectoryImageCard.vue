<template>
    <article
        class="@container min-w-0 overflow-hidden rounded-xl border border-border bg-card shadow-xs"
    >
        <slot name="cover" />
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
                <slot name="avatar" />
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
