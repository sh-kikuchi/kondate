<script setup lang="ts">
import { LoadingLoader, RadioField, TextField } from 'revuekitz'
import { onMounted, ref } from 'vue'
import {
  addAvoidedIngredient,
  fetchAvoidedIngredients,
  KIND_NAMES,
  type AvoidedIngredient,
  type Kind,
} from '../api/avoided'
import type { Question } from '../api/recipes'
import { fetchStapleQuestions } from '../api/staples'
import { useTask } from '../task'
import AvoidedIngredientCard from './AvoidedIngredientCard.vue'

const kinds = Object.entries(KIND_NAMES).map(([value, text]) => ({ text, value }))

const items = ref<AvoidedIngredient[] | null>(null)
const questions = ref<Question[]>([])
const name = ref('')
const kind = ref<Kind | ''>('')
const { busy, error, run } = useTask(true)

async function load() {
  const [latestItems, latestQuestions] = await Promise.all([fetchAvoidedIngredients(), fetchStapleQuestions()])
  items.value = latestItems
  questions.value = latestQuestions
}

async function add() {
  const chosen = kind.value
  if (chosen === '') {
    return
  }
  await run(async () => {
    await addAvoidedIngredient(name.value, chosen)
    name.value = ''
    kind.value = ''
    await load()
  })
}

onMounted(() => run(load))
</script>

<template>
  <section>
    <form class="add" @submit.prevent="add">
      <label for="avoided_name">避けたい食材</label>
      <TextField id="avoided_name" v-model="name" name="name" class="field" autocomplete="off" />
      <RadioField v-model="kind" name="kind" class="kinds" style-reset :items="kinds" />
      <button type="submit" :disabled="busy || !name.trim() || !kind">登録</button>
    </form>
    <LoadingLoader :show="busy" :delay="300">読み込み中</LoadingLoader>
    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <p v-if="items?.length === 0">まだ登録がありません。</p>
    <AvoidedIngredientCard
      v-for="item in items"
      :key="item.id"
      :item="item"
      :questions="questions.filter((question) => question.avoided_ingredient_id === item.id)"
      @changed="run(load)"
    />
  </section>
</template>

<style scoped>
section {
  padding: 12px;
}

.add {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.field,
button {
  min-height: 44px;
  box-sizing: border-box;
  font-size: 16px;
}

.kinds {
  display: flex;
  gap: 24px;
}

.kinds :deep(label) {
  display: inline-block;
  padding: 12px 8px;
}

.error {
  color: #b00020;
}
</style>
