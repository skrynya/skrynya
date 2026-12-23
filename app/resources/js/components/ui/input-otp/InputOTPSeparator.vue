<script setup lang="ts">
import DynamicIcon from '@/components/DynamicIcon.vue';
import type { HTMLAttributes } from "vue"

import { useForwardProps } from "reka-ui"

const props = defineProps<{ class?: HTMLAttributes["class"] }>()

const forwarded = useForwardProps(props)
</script>

<template>
  <div
    data-slot="input-otp-separator"
    role="separator"
    v-bind="forwarded"
  >
    <slot>
      <DynamicIcon name="minus" />
    </slot>
  </div>
</template>
