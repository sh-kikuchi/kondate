<script setup lang="ts">
import { RouterLink } from 'vue-router'
</script>

<template>
  <nav>
    <RouterLink to="/">とっさの一品</RouterLink>
    <RouterLink to="/settings">設定</RouterLink>
  </nav>
</template>

<style scoped>
nav {
  position: fixed;
  right: 0;
  bottom: 0;
  left: 0;
  display: flex;
  border-top: 2px solid var(--line);
  background: var(--card);
}

a {
  flex: 1;
  padding: 16px 0;
  color: inherit;
  text-align: center;
  text-decoration: none;
}

a[aria-current='page'] {
  color: var(--main);
  font-weight: bold;
  box-shadow: inset 0 4px var(--main);
}
</style>
