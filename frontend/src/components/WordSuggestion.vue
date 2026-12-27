<script setup lang="ts">
import { ref } from 'vue'
import { addNgWords, suggestWords } from '../api/avoided'
import { useTask } from '../task'

const props = defineProps<{
  /** 避けたい食材のID。 */
  id: number
  name: string
}>()
/** 選んだ言葉を保存した。 */
const emit = defineEmits<{ saved: [] }>()

/** AIの案。まだ頼んでいなければ null。 */
const words = ref<string[] | null>(null)
const chosen = ref<string[]>([])
const { busy, error, run } = useTask()

function ask() {
  words.value = null
  chosen.value = []
  return run(async () => {
    words.value = await suggestWords(props.id)
  })
}

async function save() {
  if (await run(() => addNgWords(props.id, chosen.value))) {
    words.value = null
    emit('saved')
  }
}
</script>

<template>
  <div class="suggest">
    <button v-if="!words?.length" type="button" :disabled="busy" @click="ask">
      {{ busy ? '考えています…' : '避ける言葉の案をAIに聞く' }}
    </button>
    <p v-if="words?.length === 0">新しい案はありませんでした。</p>
    <form v-else-if="words" @submit.prevent="save">
      <p>「{{ name }}」で避けたい言葉を選んでください。AIの案なので、抜けや間違いがあるかもしれません。</p>
      <label v-for="word in words" :key="word">
        <input v-model="chosen" type="checkbox" :value="word" :disabled="busy" />
        {{ word }}
      </label>
      <button type="submit" :disabled="busy || !chosen.length">選んだ言葉を足す</button>
      <button type="button" class="close" :disabled="busy" @click="words = null">やめる</button>
    </form>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
  </div>
</template>

<style scoped>
.suggest {
  margin-top: 8px;
}

label {
  display: flex;
  gap: 8px;
  align-items: center;
  min-height: 44px;
  overflow-wrap: anywhere;
}

input {
  flex-shrink: 0;
  width: 20px;
  height: 20px;
}

button {
  min-height: 44px;
  margin-right: 8px;
  padding: 0 12px;
  font-size: 16px;
}
</style>
