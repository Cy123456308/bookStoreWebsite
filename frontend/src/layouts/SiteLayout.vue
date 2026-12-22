<script setup lang="ts">
import SiteHeader from './SiteHeader.vue'
import SiteNav from './SiteNav.vue'
import SiteFooter from './SiteFooter.vue'
import AdminToolbar from '@/components/AdminToolbar.vue'
import { useAuthStore } from '@/stores/auth'
import { onMounted, onUnmounted, ref, watch } from 'vue'

const auth = useAuthStore()
const mobileMenuOpen = ref(false)
let previousBodyOverflow = ''
let bodyScrollLocked = false

watch(mobileMenuOpen, (open) => {
  if (open) {
    previousBodyOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    bodyScrollLocked = true
  } else if (bodyScrollLocked) {
    document.body.style.overflow = previousBodyOverflow
    bodyScrollLocked = false
  }
})

function closeMenuOnDesktop() {
  if (window.innerWidth > 700) mobileMenuOpen.value = false
}

onMounted(() => window.addEventListener('resize', closeMenuOnDesktop))
watch(() => auth.editing, (editing) => {
  if (editing) mobileMenuOpen.value = false
})
onUnmounted(() => {
  window.removeEventListener('resize', closeMenuOnDesktop)
  if (bodyScrollLocked) document.body.style.overflow = previousBodyOverflow
})
</script>

<template>
  <div class="site-root" @keydown.esc="mobileMenuOpen = false">
    <AdminToolbar v-if="auth.isLoggedIn" />
    <SiteHeader :mobile-menu-open="mobileMenuOpen" @toggle-mobile-menu="mobileMenuOpen = !mobileMenuOpen" />
    <SiteNav :mobile-menu-open="mobileMenuOpen" @close-mobile-menu="mobileMenuOpen = false" />
    <main class="site-main">
      <RouterView />
    </main>
    <SiteFooter />
  </div>
</template>

<style scoped>
.site-root {
  width: 100%;
  min-width: 0;
  background-color: #f3f3f3;
  color: #333;
}

.site-main {
  width: min(1200px, calc(100% - 32px));
  margin: 0 auto;
  min-height: 400px;
  padding: 24px 0;
  box-sizing: border-box;
}

@media (max-width: 480px) {
  .site-main { width: calc(100% - 24px); padding: 18px 0; }
}
</style>
