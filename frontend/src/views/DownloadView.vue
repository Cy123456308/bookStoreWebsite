<script setup lang="ts">
import SizeEditor from '@/components/SizeEditor.vue'
import SizedText from '@/components/SizedText.vue'
import { onMounted, ref } from 'vue'
import { createDownload, deleteDownload, updateDownload } from '@/api'
import { useAuthStore } from '@/stores/auth'
import { useDownloadsStore } from '@/stores/downloads'
import type { DownloadFile } from '@/types'

const auth = useAuthStore()
const downloads = useDownloadsStore()
const draft = ref<Partial<DownloadFile> | null>(null)
const editingId = ref<string | null>(null)
const saving = ref(false)
const message = ref('')

onMounted(() => downloads.loadDownloads().catch(() => { message.value = '一覧を読み込めませんでした。' }))

function newDownload() {
  editingId.value = null
  draft.value = { name: '', url: '', size: '', description: '', publishedAt: new Date().toISOString().slice(0, 10) }
  message.value = ''
}

function editDownload(item: DownloadFile) {
  editingId.value = item.id
  draft.value = { ...item }
  message.value = ''
}

async function saveDownload() {
  if (!draft.value?.name?.trim() || !draft.value.url?.trim()) {
    message.value = '名称とURLを入力してください。'
    return
  }
  saving.value = true
  message.value = ''
  try {
    const item = { ...draft.value, name: draft.value.name.trim(), url: draft.value.url.trim() }
    if (editingId.value) await updateDownload(editingId.value, item)
    else await createDownload(item)
    downloads.loaded = false
    await downloads.loadDownloads()
    draft.value = null
    message.value = '保存しました。'
  } catch (e) {
    message.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    saving.value = false
  }
}

async function removeDownload(item: DownloadFile) {
  if (!confirm(`「${item.name}」を削除しますか？`)) return
  try {
    await deleteDownload(item.id)
    downloads.downloads = downloads.downloads.filter((download) => download.id !== item.id)
    message.value = '削除しました。'
  } catch (e) {
    message.value = e instanceof Error ? e.message : '削除に失敗しました。'
  }
}
</script>

<template>
  <section class="downloads-page">
    <header class="downloads-page__header">
      <h1>ダウンロード</h1>
      <button v-if="auth.editing" type="button" @click="newDownload">+ 項目を追加</button>
    </header>
    <p v-if="message" class="downloads-page__message" role="status">{{ message }}</p>
    <form v-if="auth.editing && draft" class="downloads-page__editor" @submit.prevent="saveDownload">
      <label>名称<input v-model="draft.name" required /></label>
      <label>ファイルURL<input v-model="draft.url" type="url" required /></label>
      <label>サイズ<input v-model="draft.size" placeholder="例: 2.4 MB" /></label>
      <label>公開日<input v-model="draft.publishedAt" type="date" /></label>
      <div class="downloads-page__wide">説明<SizeEditor v-model="draft.description" label="説明" :rows="3" /></div>
      <div class="downloads-page__actions"><button type="button" @click="draft = null">キャンセル</button><button type="submit" :disabled="saving">{{ saving ? '保存中…' : '保存' }}</button></div>
    </form>
    <ul v-if="downloads.downloads.length" class="downloads-page__list">
      <li v-for="item in downloads.downloads" :key="item.id">
        <a :href="item.url" target="_blank" rel="noopener noreferrer">{{ item.name }}</a>
        <span v-if="item.size">{{ item.size }}</span>
        <p v-if="item.description"><SizedText :value="item.description" /></p>
        <div v-if="auth.editing" class="downloads-page__item-actions"><button type="button" @click="editDownload(item)">編集</button><button type="button" @click="removeDownload(item)">削除</button></div>
      </li>
    </ul>
    <p v-else class="downloads-page__empty">ダウンロード資料はありません。</p>
  </section>
</template>

<style scoped>
.downloads-page__header { display: flex; align-items: center; justify-content: space-between; gap: 16px; border-bottom: 1px solid #ddd; margin-bottom: 20px; }
.downloads-page__header h1 { border-left: 4px solid #333; padding-left: 10px; font-size: 24px; }
.downloads-page button { padding: 8px 14px; border: 1px solid #aaa; background: #fff; cursor: pointer; }
.downloads-page__header button, .downloads-page__actions button[type="submit"] { background: #333; border-color: #333; color: #fff; }
.downloads-page__editor { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 18px; padding: 18px; border: 1px solid #ddd; background: #fff; }
.downloads-page__editor label { display: grid; gap: 5px; font-size: 13px; font-weight: 600; }
.downloads-page__editor input, .downloads-page__editor textarea { padding: 8px; border: 1px solid #ccc; font: inherit; }
.downloads-page__wide, .downloads-page__actions { grid-column: 1 / -1; }
.downloads-page__actions { display: flex; justify-content: flex-end; gap: 8px; }
.downloads-page__list { list-style: none; margin: 0; padding: 0; }
.downloads-page__list li { padding: 16px 8px; border-bottom: 1px solid #e5e5e5; }
.downloads-page__list a { color: #004b98; font-weight: 600; overflow-wrap: anywhere; }
.downloads-page__list span { margin-left: 10px; color: #777; font-size: 13px; }
.downloads-page__list p { margin: 8px 0 0; white-space: pre-line; }
.downloads-page__item-actions { display: flex; gap: 8px; margin-top: 10px; }
.downloads-page__item-actions button:last-child { color: #a00; }
.downloads-page__message, .downloads-page__empty { color: #666; }
@media (max-width: 600px) { .downloads-page__editor { grid-template-columns: 1fr; } .downloads-page__wide, .downloads-page__actions { grid-column: 1; } }
</style>
