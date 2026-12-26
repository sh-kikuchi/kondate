<script setup lang="ts">
import { TextField } from 'revuekitz'
import { ref } from 'vue'
import AppTitle from '../components/AppTitle.vue'
import { login, session } from '../session'

const loginName = ref('')
const password = ref('')
const error = ref('')
const sending = ref(false)

async function submit() {
  if (sending.value) {
    return
  }
  sending.value = true
  error.value = ''
  try {
    await login(loginName.value, password.value)
  } catch (e) {
    error.value = (e as Error).message
    password.value = ''
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <main>
    <AppTitle />
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-else-if="session.notice" role="status">{{ session.notice }}</p>
    <form @submit.prevent="submit">
      <label for="login_name">ログイン名</label>
      <TextField
        id="login_name"
        v-model="loginName"
        name="login_name"
        class="field"
        autocomplete="username"
        autocapitalize="none"
        is-required
      />
      <label for="password">パスワード</label>
      <TextField
        id="password"
        v-model="password"
        name="password"
        type="password"
        class="field"
        autocomplete="current-password"
        is-required
      />
      <button type="submit" class="primary" :disabled="sending">{{ sending ? 'ログインしています' : 'ログイン' }}</button>
    </form>
  </main>
</template>

<style scoped>
main {
  max-width: 375px;
  margin: 0 auto;
  padding: 16px;
}

form {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

/* 16pxより小さいと、iPhoneで入力するときに画面が拡大される */
.field {
  min-height: 44px;
  box-sizing: border-box;
  font-size: 16px;
}

button {
  min-height: 44px;
  margin-top: 16px;
  font-size: 16px;
}
</style>
