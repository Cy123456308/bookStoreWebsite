<script setup lang="ts">
import SizeEditor from '@/components/SizeEditor.vue'
import SizedText from '@/components/SizedText.vue'
import { sizedLines } from '@/textSize'
import { onMounted, ref } from 'vue'
import { fetchRightsBooks, fetchSite, updateSite } from '@/api'
import { useAuthStore } from '@/stores/auth'
import type { RightsBook, SiteInfo } from '@/types'
import RightsBookCard from '@/components/RightsBookCard.vue'
import { RIGHTS_INTRO, RIGHTS_PROCESS, RIGHTS_CLOSING } from '@/data/rightsContent'

const auth = useAuthStore()
const books = ref<RightsBook[]>([])
const site = ref<SiteInfo | null>(null)
const error = ref('')
const saving = ref(false)
const intro = ref(RIGHTS_INTRO)
const process = ref(RIGHTS_PROCESS)
const closing = ref(RIGHTS_CLOSING)

onMounted(async () => {
  try {
    const [firstPage, info] = await Promise.all([fetchRightsBooks(1, 100), fetchSite()])
    const allBooks = [...firstPage.items]
    for (let page = 2; allBooks.length < firstPage.total; page++) {
      const result = await fetchRightsBooks(page, 100)
      if (!result.items.length) break
      allBooks.push(...result.items)
    }
    books.value = allBooks
    site.value = info
    intro.value = info.rightsIntro || intro.value
    process.value = info.rightsProcess || process.value
    closing.value = info.rightsClosing || closing.value
  } catch {
    error.value = '情報を読み込めませんでした。'
  }
})

async function save() {
  saving.value = true
  error.value = ''
  try {
    site.value = await updateSite({ rightsIntro: intro.value, rightsProcess: process.value, rightsClosing: closing.value })
  } catch {
    error.value = '保存に失敗しました。'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="rights">
    <header class="rights__header">
      <h1>著作権代理</h1>
      <p>日中の架け橋として、日本の出版物を中国の読者へ、また中国の出版物を日本の読者へとお届けいたします。</p>
    </header>
    <template v-if="auth.isLoggedIn && auth.editing">
      <form class="rights__editor" @submit.prevent="save">
        <div>紹介文<SizeEditor v-model="intro" label="紹介文" :rows="5" /></div>
        <div>業務内容（1行につき1項目）<SizeEditor v-model="process" label="業務内容（1行につき1項目）" :rows="8" /></div>
        <div>結びの文<SizeEditor v-model="closing" label="結びの文" :rows="4" /></div>
        <button type="submit" :disabled="saving">{{ saving ? '保存中…' : '紹介文を保存' }}</button>
      </form>
    </template>
    <div v-else class="rights__copy">
      <p><SizedText :value="intro" /></p>
      <h2>主な業務</h2>
      <ul><li v-for="(item, i) in sizedLines(process)" :key="i"><SizedText :value="item" /></li></ul>
      <p><SizedText :value="closing" /></p>
      <RouterLink to="/contact" class="rights__contact">お問い合わせ</RouterLink>
    </div>
    <p v-if="error" role="alert">{{ error }}</p>
    <div class="rights__section-head"><h2>著作権契約の代表例</h2></div>
    <div v-if="books.length" class="rights__grid"><RightsBookCard v-for="book in books" :key="book.id" :book="book" /></div>
    <p v-else class="rights__empty">書籍は準備中です。</p>
  </section>
</template>

<style scoped>
.rights__header { margin: 8px 0 24px; }
.rights__header h1 { font-size: 24px; margin: 0 0 6px; border-left: 4px solid #333; padding-left: 10px; }
.rights__header p { margin: 0 0 0 14px; color: #666; font-size: 13px; }
.rights__copy { border-top: 1px solid #eee; padding: 18px 4px 30px; font-size: 14px; line-height: 1.9; white-space: pre-line; }
.rights__copy h2 { font-size: 16px; margin: 24px 0 6px; }
.rights__copy ul { padding-left: 1.7em; }
.rights__contact { display: inline-block; margin-top: 12px; background: #333; color: white; padding: 10px 24px; text-decoration: none; }
.rights__section-head { display: flex; align-items: center; border-bottom: 1px solid #ddd; margin: 16px 0 20px; }
.rights__section-head h2 { font-size: 20px; }
.rights__grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 28px 24px; }
.rights__empty { color: #777; }
.rights__editor { display: grid; gap: 16px; }
.rights__editor label { display: grid; gap: 6px; font-weight: 600; }
.rights__editor textarea { padding: 10px; font: inherit; }
.rights__editor button { justify-self: start; padding: 10px 24px; }
@media (max-width: 900px) { .rights__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .rights__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px 16px; } }
@media (max-width: 360px) { .rights__grid { grid-template-columns: 1fr; } }
</style>
