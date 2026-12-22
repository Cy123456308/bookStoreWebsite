<script setup lang="ts">
import SizeEditor from '@/components/SizeEditor.vue'
import SizedText from '@/components/SizedText.vue'
import { computed, onMounted, ref } from 'vue'
import { fetchBooks, fetchRightsBooks, updateSite } from '@/api'
import { useAuthStore } from '@/stores/auth'
import { useSiteStore } from '@/stores/site'
import RightsBookCard from '@/components/RightsBookCard.vue'
import type { Book, RightsBook, SiteInfo } from '@/types'

const rightsBooks = ref<RightsBook[]>([])
const publishedBooks = ref<Book[]>([])
const auth = useAuthStore()
const site = useSiteStore()
const defaultOverview = `平成28年の創立以来、芦屋市・芦屋川のほとりにて事業を営んでおります。
小社は、著作権代理業務をはじめ、書籍の企画・出版、ならびにこれらに付随する各種コンサルティング事業を展開しております。
ただいま小社では、中国歴史上の最高傑作絵巻として名高い『清明上河図』（北宋・張択端）を着想の源とした本格長篇ミステリー小説、『824人の四次元事件簿』をご案内しております。`
const overviewText = computed(() => site.info?.businessIntro || defaultOverview)
const overviewDraft = ref(defaultOverview)
const businessDraft = ref({ businessLead: '', businessNote: '' })
const saveMessage = ref('')
const saving = ref(false)
const rightsError = ref(false)
const booksError = ref(false)

onMounted(async () => {
  await site.loadSite().catch(() => {})
  overviewDraft.value = overviewText.value
  businessDraft.value = {
    businessLead: site.info?.businessLead || '',
    businessNote: site.info?.businessNote || '',
  }
  const [rightsResult, booksResult] = await Promise.allSettled([
    fetchRightsBooks(1, 4),
    fetchBooks({ page: 1, pageSize: 4 }),
  ])

  if (rightsResult.status === 'fulfilled') rightsBooks.value = rightsResult.value.items
  else rightsError.value = true

  if (booksResult.status === 'fulfilled') publishedBooks.value = booksResult.value.items
  else booksError.value = true
})

async function saveBusinessCopy() {
  saving.value = true
  saveMessage.value = ''
  try {
    const updated = await updateSite(businessDraft.value)
    site.info = { ...site.info, ...updated } as SiteInfo
    saveMessage.value = '保存しました。'
  } catch (e) {
    saveMessage.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    saving.value = false
  }
}

async function saveOverview() {
  saving.value = true
  saveMessage.value = ''
  try {
    const updated = await updateSite({ businessIntro: overviewDraft.value })
    site.info = { ...site.info, ...updated } as SiteInfo
    saveMessage.value = '会社と事業の紹介文を保存しました。'
  } catch (e) {
    saveMessage.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="business">
    <h1 class="business__title">業務内容</h1>
    <section class="business__overview" aria-label="会社と事業の紹介">
      <form v-if="auth.editing" class="business__overview-editor" @submit.prevent="saveOverview">
        <span>紹介文</span>
        <SizeEditor label="紹介文" v-model="overviewDraft" :rows="8" required />
        <button type="submit" :disabled="saving">{{ saving ? '保存中…' : '紹介文を保存' }}</button>
      </form>
      <p v-else><SizedText :value="overviewText" /></p>
    </section>
    <form v-if="auth.editing" class="business__editor" @submit.prevent="saveBusinessCopy">
      <div>リード文<SizeEditor v-model="businessDraft.businessLead" label="リード文" :rows="2" /></div>
      <div>補足<SizeEditor v-model="businessDraft.businessNote" label="補足" :rows="2" /></div>
      <button type="submit" :disabled="saving">{{ saving ? '保存中…' : '紹介文を保存' }}</button>
      <span v-if="saveMessage" role="status">{{ saveMessage }}</span>
    </form>
    <div v-else class="business__copy">
      <p v-if="site.info?.businessLead"><SizedText :value="site.info.businessLead" /></p>
      <p v-if="site.info?.businessNote"><SizedText :value="site.info.businessNote" /></p>
    </div>

    <section class="business__section" aria-labelledby="rights-heading">
      <header class="business__section-head">
        <h2 id="rights-heading">著作権事業</h2>
        <RouterLink class="business__more" to="/rights" aria-label="著作権事業をもっと見る">もっと見る <span aria-hidden="true">→</span></RouterLink>
      </header>
      <p v-if="rightsError" class="business__message" role="alert">書籍を読み込めませんでした。</p>
      <div v-else-if="rightsBooks.length" class="business__grid">
        <RightsBookCard v-for="book in rightsBooks" :key="book.id" :book="book" />
      </div>
      <p v-else class="business__message">書籍は準備中です。</p>
    </section>

    <section class="business__section" aria-labelledby="books-heading">
      <header class="business__section-head">
        <h2 id="books-heading">主要出版物</h2>
        <RouterLink class="business__more" to="/books" aria-label="主要出版物をもっと見る">もっと見る <span aria-hidden="true">→</span></RouterLink>
      </header>
      <p v-if="booksError" class="business__message" role="alert">書籍を読み込めませんでした。</p>
      <div v-else-if="publishedBooks.length" class="business__grid">
        <RouterLink v-for="book in publishedBooks" :key="book.id" class="business__book" :to="`/book/${book.id}`">
          <span class="business__cover">
            <img v-if="book.cover" :src="book.cover" :alt="`${book.title} の表紙`" loading="lazy" />
          </span>
          <span class="business__book-title">{{ book.title }}</span>
          <span v-if="book.author" class="business__book-author">{{ book.author }}</span>
          <span v-if="book.price" class="business__book-price">¥{{ book.price }}</span>
        </RouterLink>
      </div>
      <p v-else class="business__message">書籍は準備中です。</p>
    </section>
  </section>
</template>

<style scoped>
.business__title { margin: 8px 0 28px; padding-left: 10px; border-left: 4px solid #333; font-size: 24px; }
.business__overview { margin: 0 0 28px; padding: 22px 26px; border: 1px solid #dedede; background: #fff; }
.business__overview p { margin: 0; color: #555; font-size: 14px; line-height: 1.9; white-space: pre-line; }
.business__overview-editor { display: grid; gap: 10px; }
.business__overview-editor label { font-size: 13px; font-weight: 600; }
.business__overview-editor textarea { width: 100%; box-sizing: border-box; padding: 9px; border: 1px solid #ccc; font: inherit; line-height: 1.7; }
.business__overview-editor button { justify-self: start; padding: 8px 16px; border: 0; background: #333; color: #fff; cursor: pointer; }
.business__editor { display: grid; gap: 10px; margin: 0 0 24px; padding: 16px; border: 1px solid #ddd; background: #fff; }
.business__editor label { display: grid; gap: 5px; font-size: 13px; font-weight: 600; }
.business__editor textarea { padding: 8px; border: 1px solid #ccc; font: inherit; }
.business__editor button { justify-self: start; padding: 8px 16px; border: 0; background: #333; color: #fff; cursor: pointer; }
.business__copy { margin: -14px 0 28px; color: #555; font-size: 14px; line-height: 1.8; white-space: pre-line; }
.business__section { margin-bottom: 48px; }
.business__section-head { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 1px solid #d7d7d7; }
.business__section-head h2 { margin: 0; padding-left: 10px; border-left: 4px solid #333; font-size: 20px; }
.business__more { flex: none; padding: 6px 12px; border: 1px solid #004b98; color: #004b98; font-size: 13px; text-decoration: none; }
.business__more:hover { background: #004b98; color: #fff; }
.business__grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 24px; }
.business__book { display: flex; min-width: 0; flex-direction: column; color: inherit; text-decoration: none; }
.business__book:hover .business__book-title { color: #004b98; text-decoration: underline; }
.business__cover { display: grid; place-items: center; height: 280px; }
.business__cover img { display: block; width: min(200px, 100%); height: 280px; object-fit: contain; }
.business__book-title, .business__book-author, .business__book-price { display: block; align-self: center; width: min(200px, 100%); margin-top: 5px; font-size: 14px; line-height: 1.5; overflow-wrap: anywhere; }
.business__book-title { font-weight: 700; }
.business__book-author, .business__book-price { color: #666; font-size: 13px; }
.business__message { color: #777; font-size: 14px; }
@media (max-width: 800px) { .business__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 360px) { .business__grid { grid-template-columns: 1fr; } }
</style>
