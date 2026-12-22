<template>
  <footer class="site-footer">
    <div class="site-footer__content">
      <p class="site-footer__copy">© HIROGAWA CO.,LTD. All Rights Reserved.</p>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  background: #fff;
}

.site-footer__content {
  width: min(1200px, calc(100% - 32px));
  margin: 0 auto;
  padding: 12px 0 13px;
  text-align: center;
  font-size: 12px;
  color: #989898;
}

.site-footer__copy {
  margin: 0;
}

@media (max-width: 480px) {
  .site-footer__content { width: calc(100% - 24px); }
}
</style>
