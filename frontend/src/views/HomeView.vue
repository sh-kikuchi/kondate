<script setup lang="ts">
import { LoadingLoader } from 'revuekitz'
import { onMounted, ref } from 'vue'
import { fetchStatus, type ApiStatus } from '../api/status'

const status = ref<ApiStatus | null>(null)
const failed = ref(false)
const loading = ref(true)

onMounted(async () => {
  try {
    status.value = await fetchStatus()
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <main>
    <h1>kondate</h1>
    <LoadingLoader :show="loading" :delay="300">読み込み中</LoadingLoader>
    <p v-if="failed" role="alert">
      サーバーにつながりませんでした。サーバーが動いているか確かめて、もう一度読み込んでください。
    </p>
    <p v-else-if="status">
      {{ status.ai_available ? 'AIを使えます' : status.ai_unavailable_reason }}
    </p>
  </main>
</template>

<style scoped>
main {
  padding: 16px;
}
</style>
