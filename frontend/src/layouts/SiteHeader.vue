<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useSiteStore } from '@/stores/site'
import { updateSite } from '@/api'
import InlineEdit from '@/components/InlineEdit.vue'
import ImageField from '@/components/ImageField.vue'

const auth = useAuthStore()
const site = useSiteStore()
defineProps<{ mobileMenuOpen: boolean }>()
const emit = defineEmits<{ 'toggle-mobile-menu': [] }>()

const saving = ref(false)
const saveMsg = ref('')

onMounted(() => {
  site.loadSite().catch(() => {})
})

async function saveField(field: string, value: string) {
  if (!site.info) return
  saving.value = true
  saveMsg.value = ''
  try {
    const updated = await updateSite({ [field]: value })
    site.info = { ...site.info, ...updated }
    saveMsg.value = '保存しました'
    setTimeout(() => (saveMsg.value = ''), 2000)
  } catch {
    saveMsg.value = '保存に失敗しました'
  } finally {
    saving.value = false
  }
}

</script>

<template>
  <header class="site-header" :class="{ 'site-header--editing': auth.isLoggedIn && auth.editing }">
    <div class="site-header__top">
      <div v-if="auth.isLoggedIn && auth.editing" class="site-header__logo-editor">
        <ImageField
          :model-value="site.info?.logoUrl || ''"
          label="ロゴ画像"
          @update:model-value="(value) => saveField('logoUrl', value)"
        />
      </div>
      <RouterLink v-else class="site-header__logo" to="/sy" aria-label="ホーム">
        <img
          :src="site.info?.logoUrl || '/hirogawa-logo.jpg'"
          alt="HIROGAWA"
          class="site-header__logo-img"
        />
      </RouterLink>

      <div class="site-header__right">
        <a
          class="site-header__twitter"
          :href="site.info?.twitterUrl || '#'"
          target="_blank"
          rel="noopener"
        >
          <span class="site-header__twitter-icon">X</span>
          <span class="site-header__twitter-text">
            <InlineEdit
              :model-value="site.info?.twitterText || 'X ツイッターを利用しています。'"
              :editing="auth.editing"
              placeholder="X 文案"
              @save="(v) => saveField('twitterText', v)"
            />
          </span>
        </a>
        <button
          v-if="!auth.editing"
          class="site-header__menu-toggle"
          type="button"
          :aria-expanded="mobileMenuOpen"
          aria-controls="mobile-site-nav-links"
          :aria-label="mobileMenuOpen ? 'メニューを閉じる' : 'メニューを開く'"
          @click="emit('toggle-mobile-menu')"
        >
          <span></span><span></span><span></span>
        </button>
      </div>
    </div>
    <div v-if="auth.isLoggedIn && auth.editing" class="site-header__save-status">
      <span v-if="saving">保存中…</span>
      <span v-else-if="saveMsg" class="site-header__save-success">{{ saveMsg }}</span>
    </div>
  </header>
</template>

<style scoped>
.site-header {
  width: min(1200px, calc(100% - 32px));
  min-height: 107px;
  margin: 0 auto;
  box-sizing: border-box;
}

.site-header--editing {
  height: auto;
}

.site-header__top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 107px;
}

.site-header--editing .site-header__top {
  height: auto;
  min-height: 107px;
  padding: 12px 0;
  box-sizing: border-box;
}

.site-header__logo {
  display: flex;
  align-items: center;
  text-decoration: none;
}

.site-header__logo-editor { width: 220px; flex: none; }
.site-header__logo-editor :deep(.image-field__preview) { width: 207px; height: 73px; aspect-ratio: auto; }

.site-header__logo-img {
  width: 207px;
  height: 73px;
  object-fit: contain;
}

.site-header__logo-placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 207px;
  height: 73px;
  background: #ddd;
  border: 1px solid #ccc;
  color: #888;
  font-size: 18px;
  letter-spacing: 2px;
}

.site-header__right {
  display: flex;
  align-items: center;
  gap: 24px;
  flex: 1;
  justify-content: flex-end;
  min-width: 0;
}

.site-header__twitter {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
  text-decoration: none;
  color: #333;
}

.site-header__twitter-text { min-width: 0; }

.site-header__twitter-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 41px;
  height: 41px;
  border-radius: 50%;
  background: #000;
  color: #fff;
  font-weight: 700;
}

.site-header__twitter-text {
  font-size: 8px;
  color: #666;
}

.site-header__save-status {
  text-align: right;
  padding: 4px 0;
  font-size: 12px;
  min-height: 20px;
}

.site-header__save-success {
  color: #2a7;
}

.site-header__menu-toggle { display: none; }

@media (max-width: 700px) {
  .site-header { width: calc(100% - 32px); min-height: 82px; }
  .site-header__top { min-height: 82px; height: auto; gap: 12px; }
  .site-header__logo-img, .site-header__logo-placeholder { width: 160px; height: auto; max-height: 58px; }
  .site-header__right { flex: 0 0 auto; }
  .site-header__twitter { display: none; }
  .site-header__menu-toggle {
    display: flex;
    width: 46px;
    height: 46px;
    padding: 12px 10px;
    flex-direction: column;
    justify-content: space-between;
    border: 0;
    background: #0878d1;
    cursor: pointer;
  }
  .site-header__menu-toggle span { display: block; width: 26px; height: 3px; background: #fff; }
  .site-header--editing .site-header__top { min-height: 82px; }
}
</style>
