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
  border-top: 1px solid #ccc;
  background: #fff;
}

a {
  flex: 1;
  padding: 16px 0;
  color: inherit;
  text-align: center;
  text-decoration: none;
}

a[aria-current='page'] {
  font-weight: bold;
  box-shadow: inset 0 3px #00a968;
}
</style>
