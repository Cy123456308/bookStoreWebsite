<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { decodeText, editText, encodeText, fontSizes } from '@/textSize'
import SizedText from './SizedText.vue'

const props = defineProps<{
  modelValue?: string
  label: string
  rows?: number
  required?: boolean
  limit?: number
  placeholder?: string
  inline?: boolean
}>()
const emit = defineEmits<{
  'update:modelValue': [value: string]
  commit: []
  cancel: []
}>()

const input = ref<HTMLTextAreaElement>()
const start = ref(0)
const end = ref(0)
const emptySize = ref(0)
const content = computed(() => decodeText(props.modelValue))
const selected = computed(() => start.value < end.value)
const current = computed(() => {
  const { sizes } = content.value
  if (!sizes.length) return emptySize.value
  const range = selected.value ? sizes.slice(start.value, end.value) : sizes
  return range.every(size => size === range[0]) ? range[0] : -1
})
const uniformSize = computed(() => {
  const { sizes } = content.value
  if (!sizes.length) return emptySize.value
  return sizes.every(size => size === sizes[0]) ? sizes[0] : 0
})
const hasStyle = computed(() => content.value.sizes.some(Boolean))

watch(() => props.modelValue, value => {
  if (!value) emptySize.value = 0
  const length = content.value.text.length
  start.value = Math.min(start.value, length)
  end.value = Math.min(end.value, length)
})

function readSelection() {
  if (!input.value) return
  start.value = input.value.selectionStart
  end.value = input.value.selectionEnd
}

function changeSize(event: Event) {
  const size = Number((event.target as HTMLSelectElement).value)
  readSelection()
  const { text, sizes } = content.value
  if (!text) {
    emptySize.value = size
    input.value?.focus()
    return
  }
  const next = sizes.slice()
  if (selected.value) next.fill(size, start.value, end.value)
  else next.fill(size)
  emit('update:modelValue', encodeText({ text, sizes: next }))
  input.value?.focus({ preventScroll: true })
  input.value?.setSelectionRange(start.value, end.value)
}

function onInput() {
  if (!input.value) return
  readSelection()
  const next = editText(content.value, input.value.value, end.value, emptySize.value)
  emit('update:modelValue', encodeText(next))
}

function onLeave(event: FocusEvent) {
  if (!(event.currentTarget as HTMLElement).contains(event.relatedTarget as Node | null)) emit('commit')
}
</script>

<template>
  <div class="size-editor" @focusout="onLeave" @keydown.esc="emit('cancel')">
    <div class="size-editor__bar">
      <span>文字サイズ</span>
      <select :aria-label="label + 'の文字サイズ'" :value="current" @change="changeSize">
        <option disabled :value="-1">混在</option>
        <option :value="0">標準</option>
        <option v-for="size in fontSizes" :key="size" :value="size">{{ size }} px</option>
      </select>
      <span class="size-editor__scope">{{ selected ? '選択範囲に適用' : '全文に適用' }}</span>
      <button v-if="inline" type="button" @click="emit('commit')">保存</button>
    </div>
    <textarea
      ref="input" :value="content.text" :rows="rows || 4" :aria-label="label"
      :required="required" :maxlength="limit" :placeholder="placeholder"
      :style="uniformSize ? { fontSize: uniformSize + 'px' } : undefined"
      @input="onInput" @select="readSelection" @keyup="readSelection" @click="readSelection"
    />
    <div v-if="hasStyle" class="size-editor__preview">
      <span>プレビュー</span>
      <SizedText :value="modelValue || ''" />
    </div>
    <small v-if="limit" :class="{ 'size-editor__error': (modelValue?.length || 0) > limit }">
      {{ modelValue?.length || 0 }} / {{ limit }}（書式情報を含む）
    </small>
  </div>
</template>

<style scoped>
.size-editor {
  display: grid; grid-template-columns: minmax(0, 1fr); width: 100%; min-width: 0;
  box-sizing: border-box; border: 1px solid #bcc8d4; border-radius: 5px; overflow: hidden;
  line-height: 1.6; font-family: inherit; font-weight: 400; font-size: 14px;
  color: #25394d; white-space: normal; text-align: left; background: white;
}
.size-editor:focus-within { border-color: #004b98; box-shadow: 0 0 0 2px #004b981a; }
.size-editor__bar {
  display: flex; gap: 6px 10px; flex-wrap: wrap; align-items: center;
  padding: 6px 9px; font-size: 12px; line-height: 1.5; background: #f1f5f9;
  border-bottom: 1px solid #dce4ec;
}
.size-editor__bar select, .size-editor__bar button {
  border: 1px solid #b1c1d0; padding: 4px 8px; border-radius: 4px; font: inherit;
  color: #183c60; background: white; cursor: pointer; min-height: 30px;
}
.size-editor__bar button { margin-left: auto; background: #004b98; color: white; border-color: #004b98; }
.size-editor__scope, .size-editor small { color: #51677e; }
.size-editor textarea {
  box-sizing: border-box; width: 100%; resize: vertical; border: 0; outline: none;
  font: inherit; line-height: 1.6; padding: 9px 10px; color: #222; max-height: 50vh;
}
.size-editor__preview { border-top: 1px dashed #ccd6e0; padding: 8px 10px; max-height: 32vh; overflow: auto; line-height: 1.65; }
.size-editor__preview > span:first-child { display: block; margin-bottom: 4px; color: #51677e; font-size: 11px; }
.size-editor small { padding: 4px 10px; }
.size-editor .size-editor__error { color: #b51b23; }
</style>
