<script lang="ts" setup>
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { ToasterProps } from "vue-sonner"

import { Toaster as Sonner } from "vue-sonner"
import { cn } from "@/lib/utils"

import 'vue-sonner/style.css';

const props = defineProps<ToasterProps>()
</script>

<template>
  <Sonner
    :class="cn('toaster group', props.class)"
    :style="{
      '--normal-bg': 'var(--popover)',
      '--normal-text': 'var(--popover-foreground)',
      '--normal-border': 'var(--border)',
      '--border-radius': 'var(--radius)',
    }"
    v-bind="props"
  >
    <template #success-icon>
      <DynamicIcon name="circle-check" class="size-4" />
    </template>
    <template #info-icon>
      <DynamicIcon name="info" class="size-4" />
    </template>
    <template #warning-icon>
      <DynamicIcon name="triangle-alert" class="size-4" />
    </template>
    <template #error-icon>
      <DynamicIcon name="octagon-x" class="size-4" />
    </template>
    <template #loading-icon>
      <div>
        <DynamicIcon name="loader-2" class="size-4 animate-spin" />
      </div>
    </template>
    <template #close-icon>
      <DynamicIcon name="x" class="size-4" />
    </template>
  </Sonner>
</template>
