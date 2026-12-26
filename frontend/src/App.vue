<script setup lang="ts">
import { LoadingLoader } from 'revuekitz'
import { onMounted, ref } from 'vue'
import BottomNav from './components/BottomNav.vue'
import { loadSession, session } from './session'
import LoginView from './views/LoginView.vue'

const error = ref('')
const loading = ref(true)

onMounted(async () => {
  try {
    await loadSession()
  } catch (e) {
    error.value = (e as Error).message
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <LoadingLoader :show="loading" :delay="300">読み込み中</LoadingLoader>
  <p v-if="error" class="error" role="alert">{{ error }}</p>
  <!-- URLは変えずに画面だけを替えるので、ログインすると、見ていた画面に戻れる -->
  <template v-else-if="session.status">
    <div v-if="session.status.user" class="page">
      <RouterView />
      <BottomNav />
    </div>
    <LoginView v-else />
  </template>
</template>

<style scoped>
/* 下の固定メニューに、最後の内容が隠れないようにする */
.page {
  padding-bottom: 72px;
}

.error {
  padding: 16px;
}
</style>
