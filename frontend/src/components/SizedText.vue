<script setup lang="ts">
import { computed } from 'vue'
import { textRuns } from '@/textSize'

const props = defineProps<{ value: string }>()
const runs = computed(() => textRuns(props.value))
</script>

<template>
  <span class="sized-text"><span
    v-for="(run, i) in runs" :key="i"
    :style="run.size ? { fontSize: run.size + 'px' } : undefined"
  >{{ run.text }}</span></span>
</template>

<style scoped>
.sized-text { min-width: 0; overflow-wrap: anywhere; white-space: pre-wrap; }
</style>
