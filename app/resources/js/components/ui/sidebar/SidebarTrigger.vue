<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { HTMLAttributes } from "vue"

import { cn } from "@/lib/utils"
import { Button } from '@/components/ui/button'
import { useSidebar } from "./utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()

const { isMobile, state, toggleSidebar } = useSidebar()
</script>

<template>
  <Button
    data-sidebar="trigger"
    data-slot="sidebar-trigger"
    variant="ghost"
    size="icon"
    :class="cn('h-7 w-7', props.class)"
    @click="toggleSidebar"
  >
    <DynamicIcon name="panel-left-open" v-if="isMobile || state === 'collapsed'" />
    <DynamicIcon name="panel-left-close" v-else />
    <span class="sr-only">Toggle sidebar</span>
  </Button>
</template>
