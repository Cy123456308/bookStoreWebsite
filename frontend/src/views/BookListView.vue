<script setup lang="ts">
import SizeEditor from '@/components/SizeEditor.vue'
import { ref, computed, onMounted, watch } from 'vue'
import BookCard from '@/components/BookCard.vue'
import { useBooksStore } from '@/stores/books'
import { useAuthStore } from '@/stores/auth'
import { updateBook, createBook, deleteBook, createCategory, updateCategory, deleteCategory, fetchCategoryUsage, uploadImage } from '@/api'
import type { Book } from '@/types'
import ImageField from '@/components/ImageField.vue'

const books = useBooksStore()
const auth = useAuthStore()

const PAGE_SIZE = 12
const activeCategory = ref('')
const query = ref('')
const searchInput = ref('')
const page = ref(1)
const savingId = ref('')
const newCategoryName = ref('')
const categoryUsage = ref<Array<{ id: string; name: string; bookCount: number }>>([])
const bookDraft = ref<Partial<Book> | null>(null)
const editingBookId = ref<string | null>(null)
const draftError = ref('')
const editingCategoryId = ref('')
const categoryNameDraft = ref('')

let debounceTimer: ReturnType<typeof setTimeout> | null = null

function handleAdminError(e: unknown, fallback: string) {
  const msg = e instanceof Error ? e.message : 'unknown error'
  if (msg.includes('unauthorized')) {
    auth.logout()
    alert('ログイン期限切れです。再ログインしてください。')
    return
  }
  alert(`${fallback}: ${msg}`)
}

async function load(resetPage = true) {
  if (resetPage) page.value = 1
  await books.loadBooks({
    category: activeCategory.value || undefined,
    q: query.value || undefined,
    page: page.value,
    pageSize: PAGE_SIZE,
  })
}

function selectCategory(id: string) {
  activeCategory.value = id
  load()
}

function onSearchInput() {
  if (debounceTimer) clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    query.value = searchInput.value.trim()
    load()
  }, 300)
}

function changePage(p: number) {
  if (p < 1 || p > totalPages.value || p === page.value) return
  page.value = p
  books.loadBooks({
    category: activeCategory.value || undefined,
    q: query.value || undefined,
    page: p,
    pageSize: PAGE_SIZE,
  })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const totalPages = computed(() => Math.max(1, Math.ceil(books.total / PAGE_SIZE)))

const categoryManageItems = computed(() => {
  const usageMap = new Map(categoryUsage.value.map((c) => [c.id, c.bookCount]))
  return books.categories.map((cat) => ({
    id: cat.id,
    name: cat.name,
    bookCount: usageMap.get(cat.id) ?? 0,
  }))
})

const pageItems = computed<(number | '...')[]>(() => {
  const tp = totalPages.value
  if (tp <= 7) return Array.from({ length: tp }, (_, i) => i + 1)
  const cur = page.value
  const out: (number | '...')[] = [1]
  const start = Math.max(2, cur - 1)
  const end = Math.min(tp - 1, cur + 1)
  if (start > 2) out.push('...')
  for (let i = start; i <= end; i++) out.push(i)
  if (end < tp - 1) out.push('...')
  out.push(tp)
  return out
})

async function saveBookField(book: Book, field: string, value: string | number) {
  savingId.value = book.id
  try {
    const updated = await updateBook(book.id, { [field]: value })
    // Update the book in the store
    const idx = books.books.findIndex((b) => b.id === book.id)
    if (idx !== -1) {
      books.books[idx] = { ...books.books[idx], ...updated }
    }
  } catch (e) {
    handleAdminError(e, '保存に失敗しました')
  } finally {
    savingId.value = ''
  }
}

async function updateBookCover(book: Book, file: File) {
  savingId.value = book.id
  try {
    const upload = await uploadImage(file)
    const updated = await updateBook(book.id, { cover: upload.url })
    const idx = books.books.findIndex((b) => b.id === book.id)
    if (idx !== -1) {
      books.books[idx] = { ...books.books[idx], ...updated }
    }
  } catch (e) {
    handleAdminError(e, '画像更新に失敗しました')
  } finally {
    savingId.value = ''
  }
}

async function addBook() {
  editingBookId.value = null
  draftError.value = ''
  bookDraft.value = {
    title: '', author: '', cover: '', price: 0, isbn: '', publishDate: '',
    category: books.categories[0]?.id || '', description: '', onSale: true,
    amazonUrl: '', relatedIds: [], sampleImages: [], sortWeight: books.total, featured: false,
  }
}

function editBook(book: Book) {
  editingBookId.value = book.id
  draftError.value = ''
  bookDraft.value = { ...book }
}

async function saveBookDraft() {
  if (!bookDraft.value?.title?.trim()) {
    draftError.value = '書名を入力してください。'
    return
  }
  savingId.value = editingBookId.value || 'new'
  draftError.value = ''
  try {
    const payload = { ...bookDraft.value, title: bookDraft.value.title.trim() }
    if (editingBookId.value) {
      const updated = await updateBook(editingBookId.value, payload)
      const index = books.books.findIndex((book) => book.id === editingBookId.value)
      if (index >= 0) books.books[index] = { ...books.books[index], ...updated }
    } else {
      await createBook(payload)
      await load()
    }
    bookDraft.value = null
    editingBookId.value = null
  } catch (e) {
    draftError.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    savingId.value = ''
  }
}

async function removeBook(book: Book) {
  savingId.value = book.id
  try {
    await deleteBook(book.id)
    books.books = books.books.filter((b) => b.id !== book.id)
  } catch (e) {
    console.error('removeBook failed:', e)
    handleAdminError(e, '書籍の削除に失敗しました')
  } finally {
    savingId.value = ''
  }
}

async function toggleFeatured(book: Book) {
  savingId.value = book.id
  try {
    const updated = await updateBook(book.id, { featured: !book.featured })
    const idx = books.books.findIndex((b) => b.id === book.id)
    if (idx !== -1) {
      books.books[idx] = { ...books.books[idx], ...updated }
    }
  } catch (e) {
    console.error('toggleFeatured failed:', e)
    handleAdminError(e, '特集設定の更新に失敗しました')
  } finally {
    savingId.value = ''
  }
}

async function moveBook(book: Book, direction: 'up' | 'down') {
  const idx = books.books.findIndex((b) => b.id === book.id)
  if (idx === -1) return
  const targetIdx = direction === 'up' ? idx - 1 : idx + 1
  if (targetIdx < 0 || targetIdx >= books.books.length) return
  const other = books.books[targetIdx]
  savingId.value = book.id
  try {
    // Swap sortWeight
    const bookWeight = book.sortWeight
    const otherWeight = other.sortWeight
    await updateBook(book.id, { sortWeight: otherWeight })
    await updateBook(other.id, { sortWeight: bookWeight })
    // Update local
    books.books[idx] = { ...books.books[idx], sortWeight: otherWeight }
    books.books[targetIdx] = { ...books.books[targetIdx], sortWeight: bookWeight }
    // Reorder array
    books.books.splice(targetIdx, 0, books.books.splice(idx, 1)[0])
  } catch (e) {
    console.error('moveBook failed:', e)
    handleAdminError(e, '並び替えに失敗しました')
  } finally {
    savingId.value = ''
  }
}

async function loadCategoryUsage() {
  try {
    categoryUsage.value = await fetchCategoryUsage()
  } catch (e) {
    console.error('loadCategoryUsage failed:', e)
  }
}

async function addCategory() {
  const name = newCategoryName.value.trim()
  if (!name) return
  try {
    await createCategory({ name })
    newCategoryName.value = ''
    books.categories = []
    await books.loadCategories()
    await loadCategoryUsage()
  } catch (e) {
    handleAdminError(e, 'カテゴリ追加に失敗しました')
  }
}

function editCategory(id: string, name: string) {
  editingCategoryId.value = id
  categoryNameDraft.value = name
}

async function saveCategoryName(id: string) {
  const name = categoryNameDraft.value.trim()
  if (!name) return
  try {
    await updateCategory(id, { name })
    await books.loadCategories()
    if (activeCategory.value === id) await load(false)
    editingCategoryId.value = ''
  } catch (e) {
    handleAdminError(e, 'カテゴリ名の更新に失敗しました')
  }
}

async function removeCategory(catId: string, catName: string, bookCount: number) {
  if (bookCount > 0) {
    alert('このカテゴリには書籍があるため削除できません。')
    return
  }
  if (!confirm(`カテゴリ「${catName}」を削除しますか？`)) return
  try {
    await deleteCategory(catId)
    if (activeCategory.value === catId) {
      activeCategory.value = ''
    }
    books.categories = []
    await books.loadCategories()
    await loadCategoryUsage()
    await load(false)
  } catch (e) {
    handleAdminError(e, 'カテゴリ削除に失敗しました')
  }
}

onMounted(async () => {
  await books.loadCategories()
  await load()
  await loadCategoryUsage()
})

watch(
  () => [auth.isLoggedIn, auth.editing] as const,
  async ([loggedIn, editing]) => {
    if (loggedIn && editing) {
      await loadCategoryUsage()
    }
  },
)
</script>

<template>
  <section class="book-list">
    <header class="book-list__header">
      <h1 class="book-list__title">主要出版物</h1>
      <p class="book-list__intro">
        中国の文芸・歴史・思想・哲学・文化・民俗などを中心とした出版活動を行っております。
      </p>
    </header>

    <div class="book-list__toolbar">
      <nav class="book-list__tabs" aria-label="カテゴリ">
        <button
          type="button"
          class="book-list__tab"
          :class="{ 'book-list__tab--active': activeCategory === '' }"
          @click="selectCategory('')"
        >
          すべて
        </button>
        <button
          v-for="cat in books.categories"
          :key="cat.id"
          type="button"
          class="book-list__tab"
          :class="{ 'book-list__tab--active': activeCategory === cat.id }"
          @click="selectCategory(cat.id)"
        >
          {{ cat.name }}
        </button>
      </nav>

      <div class="book-list__search">
        <input
          v-model="searchInput"
          class="book-list__search-input"
          type="search"
          placeholder="書名・著者で検索"
          aria-label="検索"
          @input="onSearchInput"
        />
      </div>
    </div>

    <div class="book-list__meta-row">
      <p class="book-list__meta">全 {{ books.total }} 冊</p>
      <div v-if="auth.editing" class="book-list__admin-actions">
        <button type="button" class="book-list__add-btn" @click="addBook" :disabled="savingId === 'new'">
          + 書籍追加
        </button>
      </div>
    </div>

    <div v-if="auth.editing" class="book-list__category-admin">
      <h3 class="book-list__category-admin-title">カテゴリ管理</h3>
      <div class="book-list__category-create">
        <input
          v-model="newCategoryName"
          type="text"
          class="book-list__category-input"
          placeholder="新しいカテゴリ名"
          @keydown.enter.prevent="addCategory"
        />
        <button type="button" class="book-list__category-add-btn" @click="addCategory">追加</button>
      </div>
      <ul class="book-list__category-list">
        <li v-for="cat in categoryManageItems" :key="cat.id" class="book-list__category-item">
          <input v-if="editingCategoryId === cat.id" v-model="categoryNameDraft" class="book-list__category-input" @keydown.enter.prevent="saveCategoryName(cat.id)" />
          <span v-else class="book-list__category-name">{{ cat.name }}</span>
          <span class="book-list__category-count">{{ cat.bookCount }} 冊</span>
          <button v-if="editingCategoryId === cat.id" type="button" class="book-list__category-del-btn" @click="saveCategoryName(cat.id)">保存</button>
          <button v-else type="button" class="book-list__category-del-btn" @click="editCategory(cat.id, cat.name)">編集</button>
          <button
            type="button"
            class="book-list__category-del-btn"
            :disabled="cat.bookCount > 0"
            @click="removeCategory(cat.id, cat.name, cat.bookCount)"
          >
            削除
          </button>
        </li>
      </ul>
      <p class="book-list__category-hint">書籍が 0 冊のカテゴリのみ削除できます。</p>
    </div>

    <form v-if="auth.editing && bookDraft" class="book-list__editor" @submit.prevent="saveBookDraft">
      <h2>{{ editingBookId ? '書籍を編集' : '書籍を追加' }}</h2>
      <div class="book-list__editor-grid">
        <label>書名<input v-model="bookDraft.title" required /></label>
        <label>著者<input v-model="bookDraft.author" /></label>
        <label>カテゴリ<select v-model="bookDraft.category"><option value="">未分類</option><option v-for="cat in books.categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option></select></label>
        <label>価格<input v-model.number="bookDraft.price" type="number" min="0" /></label>
        <label>ISBN<input v-model="bookDraft.isbn" /></label>
        <label>発行日<input v-model="bookDraft.publishDate" type="date" /></label>
        <label>Amazon URL<input v-model="bookDraft.amazonUrl" type="url" /></label>
        <label>表示順<input v-model.number="bookDraft.sortWeight" type="number" /></label>
        <label>販売状態<select v-model="bookDraft.onSale"><option :value="true">販売中</option><option :value="false">販売停止</option></select></label>
        <label>ホームおすすめ<select v-model="bookDraft.featured"><option :value="true">はい</option><option :value="false">いいえ</option></select></label>
        <div class="book-list__editor-description">説明<SizeEditor v-model="bookDraft.description" label="書籍の説明" :rows="5" /></div>
      </div>
      <ImageField v-model="bookDraft.cover" label="表紙画像" preview-fit="contain" />
      <p v-if="draftError" class="book-list__editor-error" role="alert">{{ draftError }}</p>
      <div class="book-list__editor-actions"><button type="button" @click="bookDraft = null">キャンセル</button><button type="submit" :disabled="savingId !== ''">{{ savingId ? '保存中…' : '保存' }}</button></div>
    </form>

    <div v-if="books.books.length" class="book-list__grid">
      <div v-for="(book, idx) in books.books" :key="book.id" class="book-list__card-wrap">
        <BookCard
          :book="book"
          :on-save="auth.editing ? saveBookField : undefined"
        />
        <div v-if="auth.editing" class="book-list__card-admin">
          <button type="button" class="book-list__edit-btn" @click="editBook(book)">詳細編集</button>
          <label class="book-list__cover-btn" title="画像変更">
            <input
              type="file"
              accept="image/png,image/jpeg,image/gif,image/webp"
              @change="(e) => {
                const t = e.target as HTMLInputElement
                if (t.files?.[0]) updateBookCover(book, t.files[0])
                t.value = ''
              }"
            />
            画像
          </label>
          <button
            type="button"
            class="book-list__feat-btn"
            :class="{ 'book-list__feat-btn--active': book.featured }"
            :title="book.featured ? '特集解除' : '特集設定'"
            @click="toggleFeatured(book)"
          >
            {{ book.featured ? '★' : '☆' }}
          </button>
          <button
            type="button"
            class="book-list__move-btn"
            :disabled="idx === 0"
            @click="moveBook(book, 'up')"
            title="上へ"
          >↑</button>
          <button
            type="button"
            class="book-list__move-btn"
            :disabled="idx === books.books.length - 1"
            @click="moveBook(book, 'down')"
            title="下へ"
          >↓</button>
          <button
            type="button"
            class="book-list__del-btn"
            @click="removeBook(book)"
            title="削除"
          >✕</button>
        </div>
      </div>
    </div>
    <p v-else-if="books.loaded" class="book-list__empty">
      該当する書籍が見つかりませんでした。
    </p>
    <p v-else class="book-list__empty">書籍データを読み込み中…（占位）</p>

    <nav v-if="totalPages > 1" class="book-list__pager" aria-label="ページ送り">
      <button
        type="button"
        class="book-list__page"
        :disabled="page <= 1"
        @click="changePage(page - 1)"
      >
        ‹
      </button>
      <template v-for="(item, i) in pageItems" :key="i">
        <span v-if="item === '...'" class="book-list__ellipsis">…</span>
        <button
          v-else
          type="button"
          class="book-list__page"
          :class="{ 'book-list__page--active': item === page }"
          @click="changePage(item)"
        >
          {{ item }}
        </button>
      </template>
      <button
        type="button"
        class="book-list__page"
        :disabled="page >= totalPages"
        @click="changePage(page + 1)"
      >
        ›
      </button>
    </nav>
  </section>
</template>

<style scoped>
.book-list__header {
  margin: 8px 0 20px;
}

.book-list__title {
  font-size: 24px;
  margin: 0 0 6px;
  border-left: 4px solid #333;
  padding-left: 10px;
}

.book-list__intro {
  margin: 0 0 0 14px;
  font-size: 12px;
  color: #666;
  line-height: 1.7;
}

.book-list__toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  border-bottom: 1px solid #ddd;
  padding-bottom: 12px;
  margin-bottom: 12px;
}

.book-list__tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.book-list__tab {
  border: none;
  background: none;
  padding: 6px 14px;
  font-size: 14px;
  color: #004b98;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  font-family: inherit;
}

@media (max-width: 600px) {
  .book-list__tab { min-height: 42px; padding: 8px 12px; }
  .book-list__toolbar { align-items: stretch; }
}

.book-list__tab:hover {
  color: #000;
}

.book-list__tab--active {
  color: #000;
  border-bottom-color: #333;
  font-weight: 700;
}

.book-list__search-input {
  width: 240px;
  max-width: 100%;
  padding: 6px 10px;
  font-size: 14px;
  border: 1px solid #ccc;
  font-family: inherit;
  box-sizing: border-box;
}

.book-list__search-input:focus {
  outline: none;
  border-color: #004b98;
}

.book-list__meta-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.book-list__meta {
  font-size: 12px;
  color: #666;
  margin: 0;
}

.book-list__admin-actions {
  display: flex;
  gap: 8px;
}

.book-list__add-btn {
  padding: 6px 14px;
  background: #1a1a2e;
  color: #fff;
  border: none;
  font-size: 12px;
  cursor: pointer;
  border-radius: 3px;
}

.book-list__add-btn:hover {
  background: #e94560;
}

.book-list__add-btn:disabled {
  opacity: 0.5;
  cursor: default;
}

.book-list__card-wrap {
  position: relative;
}

.book-list__card-admin {
  display: flex;
  gap: 4px;
  margin-top: 6px;
  justify-content: center;
}

.book-list__editor { margin: 0 0 22px; padding: 18px; background: #fff; border: 1px solid #ddd; }
.book-list__editor h2 { margin: 0 0 14px; font-size: 18px; }
.book-list__editor-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 18px; margin-bottom: 16px; }
.book-list__editor-grid label { display: grid; gap: 5px; font-size: 13px; font-weight: 600; }
.book-list__editor-grid input, .book-list__editor-grid select, .book-list__editor-grid textarea { min-width: 0; width: 100%; box-sizing: border-box; padding: 8px; border: 1px solid #ccc; font: inherit; }
.book-list__editor-description { grid-column: 1 / -1; }
.book-list__editor-error { color: #b42318; font-size: 13px; }
.book-list__editor-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 14px; }
.book-list__editor-actions button, .book-list__edit-btn { padding: 6px 10px; border: 1px solid #aaa; background: #fff; color: #333; cursor: pointer; font: inherit; font-size: 12px; }
.book-list__editor-actions button[type="submit"] { border-color: #333; background: #333; color: #fff; }

@media (max-width: 600px) { .book-list__editor-grid { grid-template-columns: 1fr; } .book-list__editor-description { grid-column: 1; } }

.book-list__cover-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 8px;
  border: 1px solid #bbb;
  background: #fff;
  color: #333;
  font-size: 12px;
  border-radius: 3px;
  cursor: pointer;
}

.book-list__cover-btn:hover {
  border-color: #004b98;
  color: #004b98;
}

.book-list__cover-btn input {
  display: none;
}

.book-list__category-admin {
  border: 1px solid #e5e5e5;
  background: #fafafa;
  padding: 12px;
  margin-bottom: 16px;
}

.book-list__category-admin-title {
  margin: 0 0 10px;
  font-size: 14px;
}

.book-list__category-create {
  display: flex;
  gap: 8px;
  margin-bottom: 10px;
}

.book-list__category-input {
  width: 260px;
  max-width: 100%;
  padding: 6px 10px;
  border: 1px solid #ccc;
  font-size: 13px;
  box-sizing: border-box;
}

.book-list__category-add-btn {
  padding: 6px 12px;
  border: none;
  background: #004b98;
  color: #fff;
  font-size: 12px;
  cursor: pointer;
  border-radius: 3px;
}

.book-list__category-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.book-list__category-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 0;
  border-top: 1px solid #eee;
}

.book-list__category-name {
  flex: 1;
  min-width: 0;
}

.book-list__category-count {
  font-size: 12px;
  color: #666;
}

.book-list__category-del-btn {
  padding: 4px 10px;
  border: 1px solid #d66;
  color: #d22;
  background: #fff;
  font-size: 12px;
  cursor: pointer;
  border-radius: 3px;
}

.book-list__category-del-btn:disabled {
  opacity: 0.45;
  cursor: default;
}

.book-list__category-hint {
  margin: 8px 0 0;
  color: #666;
  font-size: 12px;
}

.book-list__feat-btn {
  padding: 2px 6px;
  border: 1px solid #ddd;
  background: #fff;
  font-size: 14px;
  cursor: pointer;
  border-radius: 3px;
  color: #999;
}

.book-list__feat-btn--active {
  color: #f5a623;
  border-color: #f5a623;
}

.book-list__feat-btn:hover {
  border-color: #f5a623;
}

.book-list__move-btn {
  padding: 2px 6px;
  border: 1px solid #ddd;
  background: #fff;
  font-size: 12px;
  cursor: pointer;
  border-radius: 3px;
}

.book-list__move-btn:hover:not(:disabled) {
  border-color: #004b98;
  color: #004b98;
}

.book-list__move-btn:disabled {
  opacity: 0.3;
  cursor: default;
}

.book-list__del-btn {
  padding: 2px 6px;
  border: 1px solid #ddd;
  background: #fff;
  font-size: 12px;
  cursor: pointer;
  border-radius: 3px;
  color: #c00;
}

.book-list__del-btn:hover {
  background: #c00;
  color: #fff;
  border-color: #c00;
}

.book-list__grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 30ch), 1fr));
  gap: 20px;
}

.book-list__empty {
  color: #888;
  padding: 24px 0;
}

.book-list__pager {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 6px;
  margin: 32px 0 8px;
}

.book-list__page {
  min-width: 40px;
  min-height: 40px;
  padding: 0 8px;
  border: 1px solid #ddd;
  background: #fff;
  color: #004b98;
  font-size: 14px;
  cursor: pointer;
  font-family: inherit;
}

.book-list__page:hover:not(:disabled):not(.book-list__page--active) {
  border-color: #999;
  color: #000;
}

.book-list__page--active {
  background: #333;
  border-color: #333;
  color: #fff;
  font-weight: 700;
  cursor: default;
}

.book-list__page:disabled {
  color: #ccc;
  cursor: default;
}

.book-list__ellipsis {
  color: #999;
  padding: 0 4px;
}
</style>
