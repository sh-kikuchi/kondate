<script setup lang="ts">
import { ChipText, LoadingLoader, RadioField } from 'revuekitz'
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import {
  DIFFICULTY_NAMES,
  fetchRecipe,
  saveAnswers,
  type Ingredient,
  type Question,
  type Recipe,
  type Verdict,
} from '../api/recipes'
import AllergyNotice from '../components/AllergyNotice.vue'

const verdicts = [
  { text: '使える', value: 'ok' },
  { text: '避ける', value: 'ng' },
]

const id = String(useRoute().params.id)
const recipe = ref<Recipe | null>(null)
const answers = ref<Record<string, Verdict>>({})
const error = ref('')
const loading = ref(true)

const keyOf = (question: Question) => `${question.avoided_ingredient_id}:${question.ingredient}`

/** 質問。料理に同じ食材が2回出てきても、1回だけ聞く。 */
const questions = computed(() =>
  recipe.value?.status === 'needs_check'
    ? [...new Map(recipe.value.questions.map((question) => [keyOf(question), question])).values()]
    : [],
)
const answered = computed(() => questions.value.every((question) => answers.value[keyOf(question)]))

/** 処理の間は読み込み中にし、失敗したら理由を出す。 */
async function run(work: () => Promise<void>) {
  loading.value = true
  error.value = ''
  try {
    await work()
  } catch (e) {
    error.value = (e as Error).message
  } finally {
    loading.value = false
  }
}

async function load() {
  recipe.value = await fetchRecipe(id)
  answers.value = {}
}

async function save() {
  await saveAnswers(questions.value.map((question) => ({ ...question, verdict: answers.value[keyOf(question)]! })))
  await load()
}

/** 量を、読みやすい順に並べる（200g、大さじ0.5）。 */
function amount({ quantity, unit }: Ingredient): string {
  const parts = [quantity ?? '', unit ?? '']
  return (/^(大さじ|小さじ|カップ)/.test(unit ?? '') ? parts.reverse() : parts).join('')
}

onMounted(() => run(load))
</script>

<template>
  <main>
    <RouterLink to="/" class="back">‹ 戻る</RouterLink>
    <LoadingLoader :show="loading" :delay="300">読み込み中</LoadingLoader>

    <template v-if="recipe">
      <h2>{{ recipe.title }}</h2>
      <p class="summary">
        <ChipText v-if="recipe.type === 'ai'" class="chip">AI作成</ChipText>
        <span v-if="recipe.status === 'ok'">
          {{ recipe.difficulty && DIFFICULTY_NAMES[recipe.difficulty] }}・{{ recipe.minutes }}分
        </span>
      </p>
      <AllergyNotice v-if="recipe.has_allergy" />

      <template v-if="recipe.status === 'ok'">
        <h3>食材</h3>
        <ul>
          <li v-for="(ingredient, index) in recipe.ingredients" :key="index">
            {{ ingredient.name }} {{ amount(ingredient) }}
          </li>
        </ul>
        <h3>手順</h3>
        <ol>
          <li v-for="(step, index) in recipe.steps" :key="index">{{ step }}</li>
        </ol>
      </template>

      <form v-else-if="recipe.status === 'needs_check'" @submit.prevent="run(save)">
        <p>答えると、食材と手順が見られます。答えは保存し、次からは聞きません。</p>
        <fieldset v-for="question in questions" :key="keyOf(question)">
          <legend>{{ question.message }}</legend>
          <RadioField
            v-model="answers[keyOf(question)]"
            :name="keyOf(question)"
            class="verdicts"
            style-reset
            :items="verdicts"
          />
        </fieldset>
        <button type="submit" :disabled="!answered || loading">答えを保存する</button>
      </form>

      <template v-else>
        <p>この料理は出せません。ほかの料理を選んでください。</p>
        <ul>
          <li v-for="reason in recipe.reasons" :key="reason">{{ reason }}</li>
        </ul>
      </template>
    </template>

    <p v-if="error" class="error" role="alert">{{ error }}</p>
  </main>
</template>

<style scoped>
main {
  max-width: 600px;
  margin: 0 auto;
  padding: 16px;
  overflow-wrap: anywhere;
}

.back {
  display: inline-block;
  padding: 12px 12px 12px 0;
}

.summary {
  display: flex;
  gap: 12px;
  align-items: center;
}

.chip {
  cursor: default;
}

li {
  margin-bottom: 8px;
}

fieldset {
  margin: 0 0 12px;
  padding: 12px;
  border: 1px solid #ccc;
}

/* 質問の文を、枠線の上ではなく枠の中に置く */
legend {
  float: left;
  width: 100%;
}

.verdicts {
  display: flex;
  clear: both;
  gap: 24px;
}

.verdicts :deep(label) {
  display: inline-block;
  padding: 12px 8px;
}

button {
  width: 100%;
  min-height: 44px;
  font-size: 16px;
}

.error {
  color: #b00020;
}
</style>
