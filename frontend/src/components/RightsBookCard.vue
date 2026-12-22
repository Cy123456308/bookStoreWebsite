<script setup lang="ts">
import type { RightsBook } from '@/types'

defineProps<{ book: RightsBook }>()
</script>

<template>
  <article class="rights-card">
    <a class="rights-card__cover" :href="book.publisherUrl" target="_blank" rel="noopener noreferrer" :aria-label="book.title ? `${book.title} の出版社ページを開く` : '出版社ページを開く'">
      <img :src="book.cover" :alt="book.title ? `${book.title} の表紙` : '代理出版書籍の表紙'" loading="lazy" />
    </a>
  </article>
</template>

<style scoped>
.rights-card { min-width: 0; }
.rights-card__cover { display: grid; place-items: center; width: 100%; height: 280px; }
.rights-card__cover img { display: block; width: min(200px, 100%); height: 280px; object-fit: contain; }
</style>
