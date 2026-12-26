<script setup lang="ts">
import { ref } from 'vue'
import AppTitle from '../components/AppTitle.vue'
import QuickDish from '../components/QuickDish.vue'
import { logout, session } from '../session'

const error = ref('')
const sending = ref(false)

async function submitLogout() {
  sending.value = true
  error.value = ''
  try {
    await logout()
  } catch (e) {
    error.value = (e as Error).message
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <main v-if="session.status">
    <AppTitle />
    <div class="user">
      <span class="name">{{ session.status.user?.display_name }}さん</span>
      <button type="button" :disabled="sending" @click="submitLogout">ログアウト</button>
    </div>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="session.status.ai_is_fake">開発用の偽物のAIを使っています</p>
    <p v-else>{{ session.status.ai_available ? 'AIを使えます' : session.status.ai_unavailable_reason }}</p>
    <QuickDish />
  </main>
</template>

<style scoped>
main {
  max-width: 600px;
  margin: 0 auto;
  padding: 16px;
}

.user {
  display: flex;
  gap: 16px;
  align-items: center;
  justify-content: space-between;
}

/* 表示名は50文字まであるので、長いときは折り返す */
.name {
  min-width: 0;
  overflow-wrap: anywhere;
}

button {
  flex-shrink: 0;
  min-height: 44px;
  padding: 0 16px;
  font-size: 16px;
}
</style>
