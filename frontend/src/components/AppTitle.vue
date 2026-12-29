<script setup lang="ts">
// 属性に直接書くと、Viteがファイルの読み込みに変え、テストで読めなくなる
const icon = `${import.meta.env.BASE_URL}favicon.svg`
</script>

<template>
  <h1><img :src="icon" alt="" width="40" height="40" />kondate</h1>
</template>

<style scoped>
h1 {
  display: flex;
  gap: 10px;
  align-items: center;
}
</style>
