<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useNavStore } from '@/stores/nav'
import { useAuthStore } from '@/stores/auth'
import { adminFetchNav, createNavItem, deleteNavItem, reorderNavItems, updateNavItem } from '@/api'
import type { NavItem } from '@/types'

const nav = useNavStore()
const auth = useAuthStore()
const route = useRoute()
const props = defineProps<{ mobileMenuOpen: boolean }>()
const emit = defineEmits<{ 'close-mobile-menu': [] }>()
const drawer = ref<HTMLElement | null>(null)
let menuTrigger: HTMLElement | null = null
const adminItems = ref<NavItem[]>([])
const draft = ref<Partial<NavItem> | null>(null)
const editingId = ref<string | null>(null)
const adminError = ref('')
const saving = ref(false)

onMounted(() => {
  nav.loadNav().catch(() => {})
  loadAdminNav()
})

const fallbackItems = [
  { id: 'f1', label: 'ホーム', to: '/sy' },
  { id: 'f3', label: '業務内容', to: '/shjs' },
  { id: 'f2', label: '刊行書籍', to: '/books' },
  { id: 'f-rights', label: '著作権事業', to: '/rights' },
  { id: 'f4', label: 'お知らせ', to: '/shhy' },
  { id: 'f6', label: '会社概要', to: '/zpxx' },
  { id: 'f7', label: 'お問い合わせ', to: '/contact' },
]

const legacyOrder = ['/sy', '/books', '/shjs', '/shhy', '/rights', '/zpxx', '/contact']
const requestedOrder = ['/sy', '/shjs', '/books', '/rights', '/shhy', '/zpxx', '/contact']

function publicNavItems<T extends { to: string; label: string }>(items: T[]): T[] {
  const publicItems = items
    .filter((item) => item.to !== '/shxw' && item.to !== '/information')
    .map((item) => {
      if (item.to === '/shhy' && ['出版トピックス', 'コラム'].includes(item.label)) return { ...item, label: 'お知らせ' }
      if (item.to === '/shjs' && ['事業内容', '業務紹介'].includes(item.label)) return { ...item, label: '業務内容' }
      return item
    })

  if (publicItems.length === legacyOrder.length && publicItems.every((item, i) => item.to === legacyOrder[i])) {
    return requestedOrder.map((to) => publicItems.find((item) => item.to === to)!)
  }

  return publicItems
}

const displayItems = computed(() => {
  return publicNavItems(nav.items.length > 0 ? nav.items : fallbackItems)
})

async function loadAdminNav() {
  if (!auth.isLoggedIn || !auth.editing) return
  try {
    adminItems.value = publicNavItems(await adminFetchNav())
  } catch (e) {
    adminError.value = e instanceof Error ? e.message : 'ナビゲーションを読み込めませんでした。'
  }
}

watch(() => [auth.isLoggedIn, auth.editing] as const, loadAdminNav)
watch(() => route.fullPath, closeMobileMenu)
watch(() => props.mobileMenuOpen, async (open) => {
  if (open) {
    menuTrigger = document.activeElement as HTMLElement
    await nextTick()
    drawer.value?.querySelector<HTMLButtonElement>('.site-nav__drawer-header button')?.focus()
  } else if (menuTrigger) {
    await nextTick()
    menuTrigger.focus()
    menuTrigger = null
  }
})

function closeMobileMenu() {
  emit('close-mobile-menu')
}

function keepFocusInDrawer(event: KeyboardEvent) {
  const focusable = drawer.value?.querySelectorAll<HTMLElement>('button, a[href]')
  if (!focusable?.length) return
  const first = focusable[0]
  const last = focusable[focusable.length - 1]
  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault()
    last?.focus()
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault()
    first?.focus()
  }
}

function createDraft() {
  editingId.value = null
  adminError.value = ''
  draft.value = { label: '', to: '/', order: adminItems.value.length, visible: true }
}

function editDraft(item: NavItem) {
  editingId.value = item.id
  adminError.value = ''
  draft.value = { ...item }
}

async function saveDraft() {
  if (!draft.value?.label?.trim() || !draft.value.to?.trim()) {
    adminError.value = '表示名とリンク先を入力してください。'
    return
  }
  saving.value = true
  adminError.value = ''
  try {
    const payload = { ...draft.value, label: draft.value.label.trim(), to: draft.value.to.trim() }
    if (editingId.value) await updateNavItem(editingId.value, payload)
    else await createNavItem(payload)
    draft.value = null
    await refreshNav()
  } catch (e) {
    adminError.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    saving.value = false
  }
}

async function refreshNav() {
  adminItems.value = publicNavItems(await adminFetchNav())
  nav.items = adminItems.value.filter((item) => item.visible)
  nav.loaded = true
}

async function removeNav(item: NavItem) {
  if (!confirm(`「${item.label}」をナビゲーションから削除しますか？`)) return
  try {
    await deleteNavItem(item.id)
    await refreshNav()
  } catch (e) {
    adminError.value = e instanceof Error ? e.message : '削除に失敗しました。'
  }
}

async function moveNav(index: number, offset: number) {
  const target = index + offset
  if (target < 0 || target >= adminItems.value.length) return
  const items = [...adminItems.value]
  ;[items[index], items[target]] = [items[target], items[index]]
  try {
    const allItems = await adminFetchNav()
    const managedIds = new Set(items.map((item) => item.id))
    const orderedItems = [...items, ...allItems.filter((item) => !managedIds.has(item.id))]
    await reorderNavItems(orderedItems.map((item, order) => ({ id: item.id, order })))
    await refreshNav()
  } catch (e) {
    adminError.value = e instanceof Error ? e.message : '並び替えに失敗しました。'
  }
}
</script>

<template>
  <nav class="site-nav" :class="{ 'site-nav--editing': auth.editing }">
    <section v-if="auth.editing" class="site-nav__admin">
      <header><strong>ナビゲーション管理</strong><button type="button" @click="createDraft">+ 項目追加</button></header>
      <form v-if="draft" @submit.prevent="saveDraft">
        <label>表示名<input v-model="draft.label" required /></label>
        <label>リンク先<input v-model="draft.to" required placeholder="/books" /></label>
        <label>順序<input v-model.number="draft.order" type="number" min="0" /></label>
        <label>表示<select v-model="draft.visible"><option :value="true">表示</option><option :value="false">非表示</option></select></label>
        <div><button type="button" @click="draft = null">キャンセル</button><button type="submit" :disabled="saving">{{ saving ? '保存中…' : '保存' }}</button></div>
      </form>
      <ul>
        <li v-for="(item, index) in adminItems" :key="item.id">
          <span>{{ index + 1 }}. {{ item.label }} → {{ item.to }} <small v-if="!item.visible">（非表示）</small></span>
          <div><button type="button" :disabled="index === 0" @click="moveNav(index, -1)">↑</button><button type="button" :disabled="index === adminItems.length - 1" @click="moveNav(index, 1)">↓</button><button type="button" @click="editDraft(item)">編集</button><button type="button" @click="removeNav(item)">削除</button></div>
        </li>
      </ul>
      <p v-if="adminError" role="alert">{{ adminError }}</p>
    </section>
    <ul id="site-nav-links" class="site-nav__list">
      <li v-for="item in displayItems" :key="item.id" class="site-nav__item">
        <RouterLink class="site-nav__link" :to="item.to">
          {{ item.label }}
        </RouterLink>
      </li>
    </ul>
    <Transition name="mobile-nav">
      <div v-if="props.mobileMenuOpen && !auth.editing" class="site-nav__overlay">
        <button class="site-nav__backdrop" type="button" aria-label="メニューを閉じる" @click="closeMobileMenu"></button>
        <section ref="drawer" class="site-nav__drawer" aria-label="サイトメニュー" @keydown.esc="closeMobileMenu" @keydown.tab="keepFocusInDrawer">
          <header class="site-nav__drawer-header">
            <strong>メニュー</strong>
            <button type="button" aria-label="メニューを閉じる" @click="closeMobileMenu">×</button>
          </header>
          <ul id="mobile-site-nav-links" class="site-nav__drawer-list">
            <li v-for="item in displayItems" :key="item.id" class="site-nav__item">
              <RouterLink class="site-nav__link" :to="item.to" @click="closeMobileMenu">
                {{ item.label }}
              </RouterLink>
            </li>
          </ul>
        </section>
      </div>
    </Transition>
  </nav>
</template>

<style scoped>
.site-nav {
  position: relative;
  width: min(1200px, calc(100% - 32px));
  height: 50px;
  margin: 0 auto;
}

.site-nav--editing {
  height: auto;
}

.site-nav__list {
  display: flex;
  height: 50px;
  list-style: none;
  margin: 0;
  padding: 0;
}

.site-nav__item {
  flex: 1;
  height: 50px;
  line-height: 50px;
  text-align: center;
  border-left: 1px solid #e6e6e6;
}

.site-nav__item:first-child {
  border-left: none;
}

.site-nav__link {
  display: block;
  height: 50px;
  line-height: 50px;
  font-size: 14px;
  font-family: 'Noto Sans CJK', 'Hiragino Sans', 'Yu Gothic', 'Microsoft YaHei', sans-serif;
  color: #004b98;
  text-decoration: none;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.site-nav__link:hover {
  color: #000;
}

.site-nav__link.router-link-active {
  color: #000;
}

.site-nav__admin { margin: 8px auto 12px; padding: 12px; border: 1px solid #ddd; background: #fff; color: #333; font-size: 12px; line-height: 1.5; }
.site-nav__admin header, .site-nav__admin li { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.site-nav__admin ul { list-style: none; margin: 8px 0 0; padding: 0; }
.site-nav__admin li { border-top: 1px solid #eee; padding: 6px 0; }
.site-nav__admin li > div, .site-nav__admin form > div { display: flex; gap: 4px; }
.site-nav__admin button { padding: 4px 8px; border: 1px solid #bbb; background: #fff; cursor: pointer; font: inherit; }
.site-nav__admin form { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; margin-top: 10px; }
.site-nav__admin form label { display: grid; gap: 3px; }
.site-nav__admin form input, .site-nav__admin form select { min-width: 0; padding: 5px; border: 1px solid #ccc; font: inherit; }
.site-nav__admin form > div { grid-column: 1 / -1; justify-content: flex-end; }
.site-nav__admin p { color: #b42318; }
@media (max-width: 700px) { .site-nav__admin form { grid-template-columns: repeat(2, minmax(0, 1fr)); } .site-nav__admin li { align-items: flex-start; flex-direction: column; } }

@media (max-width: 700px) {
  .site-nav { width: 100%; height: 0; min-height: 0; }
  .site-nav:not(.site-nav--editing) .site-nav__list { display: none; }
  .site-nav:not(.site-nav--editing) .site-nav__item {
    width: 100%; height: auto; line-height: normal; border: 0; text-align: left;
  }
  .site-nav:not(.site-nav--editing) .site-nav__link {
    height: auto; min-height: 58px; padding: 16px 24px; box-sizing: border-box;
    line-height: 26px; white-space: normal; font-size: 17px; font-weight: 600;
  }
  .site-nav--editing .site-nav__list { height: auto; flex-wrap: wrap; }
  .site-nav--editing .site-nav__item { flex: 1 1 33%; min-width: 0; }
  .site-nav--editing .site-nav__link { white-space: normal; overflow-wrap: anywhere; }
}

.site-nav__overlay { position: fixed; inset: 0; z-index: 1000; display: flex; justify-content: flex-end; }
.site-nav__backdrop { position: absolute; inset: 0; width: 100%; border: 0; background: rgba(0, 0, 0, .46); cursor: default; }
.site-nav__drawer { position: relative; z-index: 1; display: flex; flex-direction: column; width: min(82vw, 380px); height: 100%; background: #fff; box-shadow: -8px 0 28px rgba(0, 0, 0, .16); }
.site-nav__drawer-header { display: flex; flex: none; align-items: center; justify-content: space-between; min-height: 60px; padding: 0 20px; border-bottom: 1px solid #e5e5e5; font-size: 17px; }
.site-nav__drawer-header button { width: 40px; height: 40px; border: 0; background: transparent; color: #333; font-size: 30px; line-height: 1; cursor: pointer; }
.site-nav__drawer-list { overflow-y: auto; margin: 0; padding: 0; list-style: none; }
.site-nav:not(.site-nav--editing) .site-nav__drawer-list .site-nav__item { border-bottom: 1px solid #e5e5e5; }
.site-nav__drawer-list .site-nav__link.router-link-active { color: #0878d1; }
.mobile-nav-enter-active, .mobile-nav-leave-active { transition: opacity .22s ease; }
.mobile-nav-enter-active .site-nav__drawer, .mobile-nav-leave-active .site-nav__drawer { transition: transform .22s ease; }
.mobile-nav-enter-from, .mobile-nav-leave-to { opacity: 0; }
.mobile-nav-enter-from .site-nav__drawer, .mobile-nav-leave-to .site-nav__drawer { transform: translateX(100%); }

@media (min-width: 701px) { .site-nav__overlay { display: none; } }
</style>
