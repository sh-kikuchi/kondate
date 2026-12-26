<script setup lang="ts">
import { TextField } from 'revuekitz'
import { ref } from 'vue'
import { api } from '../api/client'
import { useTask } from '../task'

const current = ref('')
const next = ref('')
const again = ref('')
const changed = ref(false)
const { busy, error, run } = useTask()

async function submit() {
  changed.value = false
  if (next.value !== again.value) {
    error.value = '新しいパスワードが、確認用と違います。もう一度入力してください。'
    return
  }
  changed.value = await run(() =>
    api('PUT', 'password', { current_password: current.value, new_password: next.value }),
  )
  if (changed.value) {
    current.value = next.value = again.value = ''
  }
}
</script>

<template>
  <form @submit.prevent="submit">
    <label for="current">今のパスワード</label>
    <TextField id="current" v-model="current" type="password" class="field" autocomplete="current-password" is-required />
    <label for="next">新しいパスワード（8文字以上）</label>
    <TextField id="next" v-model="next" type="password" class="field" autocomplete="new-password" is-required />
    <label for="again">新しいパスワード（確認用）</label>
    <TextField id="again" v-model="again" type="password" class="field" autocomplete="new-password" is-required />
    <button type="submit" :disabled="busy">変える</button>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="changed" role="status">パスワードを変えました。</p>
  </form>
</template>

<style scoped>
form {
  display: flex;
  flex-direction: column;
  gap: 8px;
  padding: 12px;
}

.field,
button {
  min-height: 44px;
  box-sizing: border-box;
  font-size: 16px;
}

.error {
  color: #b00020;
}
</style>
