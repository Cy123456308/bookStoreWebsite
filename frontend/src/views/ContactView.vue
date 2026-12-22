<script setup lang="ts">
import SizeEditor from '@/components/SizeEditor.vue'
import SizedText from '@/components/SizedText.vue'
import { decodeText } from '@/textSize'
import { ref, reactive, onMounted } from 'vue'
import { submitContact } from '@/api'
import { updateSite } from '@/api'
import { useSiteStore } from '@/stores/site'
import { useAuthStore } from '@/stores/auth'
import ImageField from '@/components/ImageField.vue'

const site = useSiteStore()
const auth = useAuthStore()
const contactSettings = ref({ email: '', phone: '', twitterUrl: '', address: '' })
const contactPanelMode = ref<'details' | 'text' | 'image'>('details')
const contactPanelText = ref('')
const contactPanelImage = ref('')
const contactPanelImage2 = ref('')
const settingsMessage = ref('')
const settingsError = ref('')
const savingSettings = ref(false)
const subjects = ['書籍について', 'ご注文について', 'お知らせについて', 'その他']

const form = reactive({
  name: '',
  email: '',
  phone: '',
  organization: '',
  postalCode: '',
  address: '',
  subject: '書籍について',
  message: '',
})

const submitted = ref(false)
const sending = ref(false)
const error = ref('')

onMounted(async () => {
  await site.loadSite()
  contactSettings.value = {
    email: site.info?.email || '',
    phone: site.info?.phone || '',
    twitterUrl: site.info?.twitterUrl || '',
    address: site.info?.address || '',
  }
  contactPanelMode.value = site.info?.contactPanelMode || 'details'
  contactPanelText.value = site.info?.contactPanelText || ''
  contactPanelImage.value = site.info?.contactPanelImage || ''
  contactPanelImage2.value = site.info?.contactPanelImage2 || ''
})

async function saveContactSettings() {
  savingSettings.value = true
  settingsMessage.value = ''
  settingsError.value = ''
  try {
    if (contactPanelMode.value === 'text' && !decodeText(contactPanelText.value).text.trim()) {
      throw new Error('表示する文章を入力してください。')
    }
    if (contactPanelMode.value === 'image' && !contactPanelImage.value && !contactPanelImage2.value) {
      throw new Error('表示する画像を1枚以上選択してください。')
    }
    if (contactPanelText.value.length > 10000) {
      throw new Error('書式情報を含めて10,000文字以内にしてください。')
    }
    const updated = await updateSite({
      ...contactSettings.value,
      contactPanelMode: contactPanelMode.value,
      contactPanelText: contactPanelText.value,
      contactPanelImage: contactPanelImage.value,
      contactPanelImage2: contactPanelImage2.value,
    })
    site.info = { ...site.info, ...updated } as typeof site.info
    settingsMessage.value = '保存しました。'
  } catch (e) {
    settingsError.value = e instanceof Error ? e.message : '保存に失敗しました。'
  } finally {
    savingSettings.value = false
  }
}

async function onContactImageChange(slot: 1 | 2, url: string) {
  if (savingSettings.value) return
  const previousImage = contactPanelImage.value
  const previousImage2 = contactPanelImage2.value
  const previousMode = contactPanelMode.value
  if (slot === 1) contactPanelImage.value = url
  else contactPanelImage2.value = url
  const nextMode = contactPanelImage.value || contactPanelImage2.value ? 'image' : 'details'
  contactPanelMode.value = nextMode
  savingSettings.value = true
  settingsMessage.value = ''
  settingsError.value = ''
  try {
    const updated = await updateSite({
      contactPanelMode: nextMode,
      contactPanelImage: contactPanelImage.value,
      contactPanelImage2: contactPanelImage2.value,
    })
    site.info = { ...site.info, ...updated } as typeof site.info
    settingsMessage.value = url ? '画像を公開しました。' : '画像の表示を解除しました。'
  } catch (e) {
    contactPanelImage.value = previousImage
    contactPanelImage2.value = previousImage2
    contactPanelMode.value = previousMode
    settingsError.value = e instanceof Error ? e.message : '画像の保存に失敗しました。'
  } finally {
    savingSettings.value = false
  }
}

async function onSubmit() {
  error.value = ''
  if (!form.name.trim()) {
    error.value = '氏名を入力してください。'
    return
  }
  if (!form.email.trim() && !form.phone.trim()) {
    error.value = 'メールアドレスまたは電話番号のいずれかを入力してください。'
    return
  }
  if (!form.message.trim()) {
    error.value = 'メッセージを入力してください。'
    return
  }
  sending.value = true
  try {
    const res = await submitContact({ ...form })
    if (res.ok) submitted.value = true
  } catch (e) {
    error.value = e instanceof Error ? e.message : '送信に失敗しました'
  } finally {
    sending.value = false
  }
}

function reset() {
  submitted.value = false
  form.name = ''
  form.email = ''
  form.phone = ''
  form.organization = ''
  form.postalCode = ''
  form.address = ''
  form.subject = '書籍について'
  form.message = ''
}
</script>

<template>
  <section class="contact">
    <header class="contact__header">
      <h1 class="contact__title">お問い合わせ</h1>
      <p class="contact__intro">
        ご連絡・ご質問などがございましたら、お気軽にお問い合わせください。以下の項目に必要事項をご入力のうえ、ページ下部の「送信」ボタンをクリックしてください。
      </p>
    </header>

    <div class="contact__layout">
      <!-- フォーム -->
      <div class="contact__form-wrap">
        <p v-if="submitted" class="contact__done">
          ご連絡いただきありがとうございます。確認次第、改めてご連絡いたします。
          <button type="button" class="contact__again" @click="reset">
            もう一度送信する
          </button>
        </p>

        <form v-else class="contact__form" @submit.prevent="onSubmit">
          <div class="contact__grid">
            <label class="contact__field">
              <span class="contact__label">氏名<span class="contact__req">＊</span></span>
              <input v-model="form.name" type="text" />
            </label>
            <label class="contact__field">
              <span class="contact__label">ご所属</span>
              <input v-model="form.organization" type="text" />
            </label>

            <label class="contact__field">
              <span class="contact__label">メール</span>
              <input v-model="form.email" type="email" placeholder="example@hirogawa.com" />
            </label>
            <label class="contact__field">
              <span class="contact__label">電話番号</span>
              <input v-model="form.phone" type="tel" placeholder="090-0000-0000" />
            </label>

            <label class="contact__field">
              <span class="contact__label">郵便番号</span>
              <input v-model="form.postalCode" type="text" placeholder="000-0000" />
            </label>
            <label class="contact__field">
              <span class="contact__label">ご住所</span>
              <input v-model="form.address" type="text" />
            </label>
          </div>

          <label class="contact__field">
            <span class="contact__label">お問い合わせ種別</span>
            <select v-model="form.subject">
              <option v-for="s in subjects" :key="s" :value="s">{{ s }}</option>
            </select>
          </label>

          <label class="contact__field">
            <span class="contact__label">メッセージ<span class="contact__req">＊</span></span>
            <textarea v-model="form.message" rows="6"></textarea>
          </label>

          <button class="contact__submit" type="submit" :disabled="sending">
            {{ sending ? '送信中…' : '送信' }}
          </button>
          <p v-if="error" class="contact__error">{{ error }}</p>
        </form>
      </div>

      <!-- 管理者が連絡先、文章、画像の表示を切り替えられるエリア -->
      <aside class="contact__info">
        <form v-if="auth.editing" class="contact__settings" @submit.prevent="saveContactSettings">
          <label>右側の表示
            <select v-model="contactPanelMode">
              <option value="details">お問い合わせ先</option>
              <option value="text">自由な文章</option>
              <option value="image">画像</option>
            </select>
          </label>
          <template v-if="contactPanelMode === 'details'">
            <label>メール<input v-model="contactSettings.email" type="email" /></label>
            <label>電話<input v-model="contactSettings.phone" type="tel" /></label>
            <label>X / Twitter URL<input v-model="contactSettings.twitterUrl" type="url" /></label>
            <label>住所<input v-model="contactSettings.address" /></label>
          </template>
          <div v-else-if="contactPanelMode === 'text'">表示する文章
            <SizeEditor v-model="contactPanelText" label="表示する文章" :rows="8" :limit="10000" />
          </div>
          <p class="contact__settings-hint">画像を選ぶと、右側の表示が自動で画像に切り替わります。1枚だけでも表示できます。</p>
          <ImageField :model-value="contactPanelImage" :disabled="savingSettings" label="上の画像" preview-fit="contain" @update:model-value="(url) => onContactImageChange(1, url)" />
          <button v-if="contactPanelImage" type="button" class="contact__remove-image" :disabled="savingSettings" @click="onContactImageChange(1, '')">上の画像を外す</button>
          <ImageField :model-value="contactPanelImage2" :disabled="savingSettings" label="下の画像" preview-fit="contain" @update:model-value="(url) => onContactImageChange(2, url)" />
          <button v-if="contactPanelImage2" type="button" class="contact__remove-image" :disabled="savingSettings" @click="onContactImageChange(2, '')">下の画像を外す</button>
          <button type="submit" :disabled="savingSettings">{{ savingSettings ? '保存中…' : '表示内容を保存' }}</button>
          <p v-if="settingsMessage" role="status">{{ settingsMessage }}</p>
          <p v-if="settingsError" class="contact__settings-error" role="alert">{{ settingsError }}</p>
        </form>
        <template v-if="!site.info?.contactPanelMode || site.info.contactPanelMode === 'details'">
          <h2 class="contact__info-title">お問い合わせ先</h2>
          <ul class="contact__info-list">
            <li v-if="site.info?.email" class="contact__info-item">
              <span class="contact__info-label">メール</span>
              <a :href="`mailto:${site.info.email}`">{{ site.info.email }}</a>
            </li>
            <li v-if="site.info?.phone" class="contact__info-item">
              <span class="contact__info-label">電話</span>
              <span>{{ site.info.phone }}</span>
            </li>
            <li v-if="site.info?.address" class="contact__info-item">
              <span class="contact__info-label">所在地</span>
              <span>{{ site.info.address }}</span>
            </li>
            <li v-if="site.info?.twitterUrl" class="contact__info-item">
              <span class="contact__info-label">X（Twitter）</span>
              <a :href="site.info.twitterUrl" target="_blank" rel="noopener">
                {{ site.info.twitterUrl }}
              </a>
            </li>
          </ul>
          <p class="contact__info-note">
            ※ 郵便番号・ご住所の入力は任意です。メールまたは電話番号のいずれかをご入力ください。
          </p>
        </template>
        <p v-else-if="site.info.contactPanelMode === 'text'" class="contact__custom-text"><SizedText :value="site.info.contactPanelText || ''" /></p>
        <div v-else-if="site.info.contactPanelMode === 'image'" class="contact__image-stack">
          <div v-if="site.info.contactPanelImage" class="contact__image-frame">
            <img class="contact__custom-image" :src="site.info.contactPanelImage" alt="お問い合わせ先の画像 1" />
          </div>
          <div v-if="site.info.contactPanelImage2" class="contact__image-frame">
            <img class="contact__custom-image" :src="site.info.contactPanelImage2" alt="お問い合わせ先の画像 2" />
          </div>
        </div>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.contact__header {
  margin: 8px 0 24px;
}

.contact__title {
  font-size: 24px;
  margin: 0 0 6px;
  border-left: 4px solid #333;
  padding-left: 10px;
}

.contact__intro {
  margin: 0 0 0 14px;
  font-size: 13px;
  color: #666;
  line-height: 1.8;
}

.contact__layout {
  display: flex;
  gap: 40px;
  align-items: flex-start;
}

.contact__form-wrap {
  flex: 1 1 auto;
  min-width: 0;
}

.contact__form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.contact__grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.contact__field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.contact__label {
  font-size: 13px;
  color: #333;
}

.contact__req {
  color: #c00;
  margin-left: 4px;
}

.contact__field input,
.contact__field select,
.contact__field textarea {
  padding: 9px 10px;
  border: 1px solid #ccc;
  font: inherit;
  color: #333;
  box-sizing: border-box;
  width: 100%;
}

.contact__field input:focus,
.contact__field select:focus,
.contact__field textarea:focus {
  outline: none;
  border-color: #004b98;
}

.contact__submit {
  align-self: flex-start;
  padding: 11px 36px;
  background: #333;
  color: #fff;
  border: none;
  font-size: 15px;
  cursor: pointer;
  font-family: inherit;
}

.contact__submit:hover:not(:disabled) {
  background: #000;
}

.contact__submit:disabled {
  opacity: 0.6;
  cursor: default;
}

.contact__error {
  color: #c00;
  font-size: 13px;
  margin: 0;
}

.contact__done {
  color: #2a7;
  font-size: 15px;
  line-height: 2;
}

.contact__again {
  display: inline-block;
  margin-left: 12px;
  background: none;
  border: 1px solid #2a7;
  color: #2a7;
  font-size: 13px;
  padding: 4px 14px;
  cursor: pointer;
  font-family: inherit;
}

.contact__info {
  flex: 0 0 380px;
  box-sizing: border-box;
  border: 1px solid #eee;
  padding: 20px;
  background: #fafafa;
}

.contact__info-title {
  font-size: 16px;
  margin: 0 0 14px;
  padding-bottom: 8px;
  border-bottom: 2px solid #333;
}

.contact__settings { display: grid; gap: 8px; margin-bottom: 14px; padding: 12px; background: #fff; border: 1px solid #ddd; }
.contact__settings label { display: grid; gap: 4px; font-size: 12px; color: #555; }
.contact__settings input,
.contact__settings select,
.contact__settings textarea { min-width: 0; width: 100%; box-sizing: border-box; padding: 6px; border: 1px solid #ccc; font: inherit; }
.contact__settings button { justify-self: start; padding: 7px 12px; border: 0; background: #333; color: #fff; cursor: pointer; }
.contact__settings .contact__remove-image { background: #fff; border: 1px solid #b42318; color: #b42318; }
.contact__settings button:disabled { opacity: 0.6; cursor: default; }
.contact__settings p { margin: 0; color: #26734d; font-size: 12px; }
.contact__settings .contact__settings-hint { color: #666; line-height: 1.5; }
.contact__settings .contact__settings-error { color: #b42318; }
.contact__settings :deep(.image-field__preview) { width: 100%; aspect-ratio: 3 / 2; }

.contact__custom-text {
  margin: 0;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  line-height: 1.8;
}

.contact__image-stack { display: grid; gap: 20px; }

.contact__image-frame { width: 100%; aspect-ratio: 3 / 2; }

.contact__custom-image {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.contact__info-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.contact__info-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 10px 0;
  border-bottom: 1px solid #eee;
  font-size: 13px;
  word-break: break-all;
}

.contact__info-label {
  font-size: 11px;
  color: #999;
}

.contact__info-item a {
  color: #004b98;
  text-decoration: none;
}

.contact__info-item a:hover {
  color: #000;
}

.contact__info-note {
  margin: 14px 0 0;
  font-size: 11px;
  color: #999;
  line-height: 1.7;
}

@media (max-width: 860px) {
  .contact__layout {
    flex-direction: column;
  }
  .contact__info {
    flex: 1 1 auto;
    width: 100%;
    box-sizing: border-box;
  }
}

@media (max-width: 560px) {
  .contact__grid {
    grid-template-columns: 1fr;
  }
  .contact__submit { min-height: 48px; min-width: 112px; }
  .contact__info { padding: 16px; }
}
</style>
