<script setup lang="ts">
import { LoadingLoader, TextField } from 'revuekitz'
import { onMounted, ref } from 'vue'
import { fetchStaples, saveStaple } from '../api/staples'
import { splitNames } from '../names'
import { useTask } from '../task'
import NameChips from './NameChips.vue'

const names = ref<string[] | null>(null)
const text = ref('')
const { busy, error, run } = useTask(true)

async function load() {
  names.value = await fetchStaples()
}

async function add() {
  for (const name of splitNames(text.value)) {
    names.value = await saveStaple(name, true)
  }
  text.value = ''
}

async function remove(name: string) {
  names.value = await saveStaple(name, false)
}

onMounted(() => run(load))
</script>

<template>
  <section>
    <p>いつも家にある食材です。入力しなくても、料理に使われます。</p>
    <form @submit.prevent="run(add)">
      <TextField v-model="text" name="staple" class="field" autocomplete="off" aria-label="常備品" />
      <button type="submit" :disabled="busy">追加</button>
    </form>
    <LoadingLoader :show="busy" :delay="300">読み込み中</LoadingLoader>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="names?.length === 0">常備品はありません。</p>
    <NameChips v-else-if="names" :names="names" :disabled="busy" @remove="(name) => run(() => remove(name))" />
  </section>
</template>

<style scoped>
section {
  padding: 12px;
}

form {
  display: flex;
  gap: 8px;
}

.field {
  flex: 1;
  min-width: 0;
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
