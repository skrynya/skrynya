<script lang="ts" setup>
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { HTMLAttributes } from "vue"

import { cn } from "@/lib/utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <li
    data-slot="breadcrumb-separator"
    role="presentation"
    aria-hidden="true"
    :class="cn('[&>svg]:size-3.5', props.class)"
  >
    <slot>
      <DynamicIcon name="chevron-right" />
    </slot>
  </li>
</template>
