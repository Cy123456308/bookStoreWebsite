<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { adminFetchRightsBooks, createRightsBook, deleteRightsBook, fetchRightsBooks, updateRightsBook } from '@/api'
import { useAuthStore } from '@/stores/auth'
import type { RightsBook } from '@/types'
import RightsBookCard from '@/components/RightsBookCard.vue'
import ImageField from '@/components/ImageField.vue'

const auth = useAuthStore()
const books = ref<RightsBook[]>([])
const page = ref(1)
const total = ref(0)
const error = ref('')
const saving = ref(false)
const editorError = ref('')
const draft = ref<Partial<RightsBook> | null>(null)
const editingId = ref<string | null>(null)
const pageSize = 24
const visiblePageSize = () => auth.isLoggedIn ? 100 : pageSize

async function load(next: number) {
  error.value = ''
  try {
    const result = auth.isLoggedIn
      ? await adminFetchRightsBooks(next)
      : await fetchRightsBooks(next, pageSize)
    books.value = result.items
    total.value = result.total
    page.value = result.page
  } catch {
    error.value = '書籍を読み込めませんでした。'
  }
}

function newBook() {
  editingId.value = null
  editorError.value = ''
  draft.value = { title: '', author: '', publisher: '', cover: '', publisherUrl: '', sortOrder: total.value, visible: true }
}

function editBook(book: RightsBook) {
  editingId.value = book.id
  editorError.value = ''
  draft.value = { ...book }
}

async function saveBook() {
  if (!draft.value) return
  saving.value = true
  editorError.value = ''
  try {
    const payload = {
      title: draft.value.title?.trim() || '',
      author: draft.value.author?.trim() || '',
      publisher: draft.value.publisher?.trim() || '',
      cover: draft.value.cover || '',
      publisherUrl: draft.value.publisherUrl || '',
      sortOrder: Number(draft.value.sortOrder) || 0,
      visible: draft.value.visible ?? true,
    }
    if (editingId.value) await updateRightsBook(editingId.value, payload)
    else await createRightsBook(payload)
    draft.value = null
    await load(page.value)
  } catch (e) {
    editorError.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    saving.value = false
  }
}

async function removeBook(book: RightsBook) {
  if (!confirm(`「${book.title || '無題'}」を削除しますか？`)) return
  try {
    await deleteRightsBook(book.id)
    await load(page.value)
  } catch (e) {
    error.value = e instanceof Error ? e.message : '削除に失敗しました。'
  }
}

onMounted(() => load(1))
</script>

<template>
  <section class="rights-list">
    <RouterLink to="/rights">‹ 著作権代理へ戻る</RouterLink>
    <h1>著作権契約の代表例</h1>
    <button v-if="auth.editing" class="rights-list__add" type="button" @click="newBook">+ 代理書籍を追加</button>
    <form v-if="auth.editing && draft" class="rights-list__editor" @submit.prevent="saveBook">
      <h2>{{ editingId ? '代理書籍を編集' : '代理書籍を追加' }}</h2>
      <div class="rights-list__fields">
        <label>書名<input v-model="draft.title" /></label>
        <label>著者<input v-model="draft.author" /></label>
        <label>出版社<input v-model="draft.publisher" /></label>
        <label>出版社ページ URL<input v-model="draft.publisherUrl" type="url" required placeholder="https://" /></label>
        <label>表示順<input v-model.number="draft.sortOrder" type="number" min="0" /></label>
        <label>公開<select v-model="draft.visible"><option :value="true">はい</option><option :value="false">いいえ</option></select></label>
      </div>
      <ImageField v-model="draft.cover" label="表紙画像" preview-fit="contain" />
      <p v-if="editorError" role="alert">{{ editorError }}</p>
      <div class="rights-list__editor-actions"><button type="button" @click="draft = null">キャンセル</button><button type="submit" :disabled="saving">{{ saving ? '保存中…' : '保存' }}</button></div>
    </form>
    <p v-if="error" role="alert">{{ error }}</p>
    <p v-else>全 {{ total }} 冊</p>
    <div class="rights-list__grid">
      <article v-for="book in books" :key="book.id" class="rights-list__item">
        <RightsBookCard :book="book" />
        <div v-if="auth.editing" class="rights-list__book-actions">
          <button type="button" @click="editBook(book)">編集</button>
          <button type="button" @click="removeBook(book)">削除</button>
        </div>
      </article>
    </div>
    <div v-if="total > visiblePageSize()" class="rights-list__pager">
      <button :disabled="page <= 1" @click="load(page - 1)">前へ</button>
      <span>{{ page }} / {{ Math.ceil(total / pageSize) }}</span>
      <button :disabled="page * visiblePageSize() >= total" @click="load(page + 1)">次へ</button>
    </div>
  </section>
</template>

<style scoped>
.rights-list > a { color: #004b98; font-size: 14px; }
h1 { font-size: 24px; border-left: 4px solid #333; padding-left: 10px; margin: 24px 0 16px; }
.rights-list > p { color: #666; font-size: 13px; }
.rights-list__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 36px; margin-top: 24px; }
.rights-list__pager { display: flex; justify-content: center; align-items: center; gap: 18px; margin: 36px 0; }
.rights-list__pager button { min-height: 44px; padding: 8px 20px; }
.rights-list__add, .rights-list__editor-actions button, .rights-list__book-actions button { padding: 8px 14px; border: 1px solid #aaa; background: #fff; cursor: pointer; }
.rights-list__add { margin: 10px 0; background: #333; color: #fff; border-color: #333; }
.rights-list__editor { margin: 16px 0 24px; padding: 18px; border: 1px solid #ddd; background: #fff; }
.rights-list__editor h2 { margin: 0 0 14px; font-size: 18px; }
.rights-list__fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
.rights-list__fields label { display: grid; gap: 5px; font-size: 13px; font-weight: 600; }
.rights-list__fields input, .rights-list__fields select { padding: 8px; border: 1px solid #ccc; font: inherit; }
.rights-list__editor-actions, .rights-list__book-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 12px; }
.rights-list__item { min-width: 0; }
.rights-list__book-actions button:last-child { color: #a00; }
@media (max-width: 900px) { .rights-list__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px 20px; } }
@media (max-width: 480px) { .rights-list__grid { gap: 22px 12px; } }
@media (max-width: 350px) { .rights-list__grid { grid-template-columns: 1fr; } }
@media (max-width: 600px) { .rights-list__fields { grid-template-columns: 1fr; } }
</style>
