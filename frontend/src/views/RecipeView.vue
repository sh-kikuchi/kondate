<script setup lang="ts">
import { ChipText, LoadingLoader } from 'revuekitz'
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { DIFFICULTY_NAMES, fetchRecipe, type Ingredient, type Recipe } from '../api/recipes'
import AllergyNotice from '../components/AllergyNotice.vue'
import QuestionForm from '../components/QuestionForm.vue'
import { useTask } from '../task'

const id = String(useRoute().params.id)
const recipe = ref<Recipe | null>(null)
const { busy, error, run } = useTask(true)

async function load() {
  recipe.value = await fetchRecipe(id)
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
    <LoadingLoader :show="busy" :delay="300">読み込み中</LoadingLoader>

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
        <ul class="ingredients">
          <li v-for="(ingredient, index) in recipe.ingredients" :key="index">
            <span>{{ ingredient.name }}</span> <span>{{ amount(ingredient) }}</span>
          </li>
        </ul>
        <h3>手順</h3>
        <ol>
          <li v-for="(step, index) in recipe.steps" :key="index">{{ step }}</li>
        </ol>
      </template>

      <template v-else-if="recipe.status === 'needs_check'">
        <p>答えると、食材と手順が見られます。答えは保存し、次からは聞きません。</p>
        <QuestionForm :questions="recipe.questions" require-all @saved="run(load)" />
      </template>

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

h3 {
  margin: 24px 0 8px;
  padding-bottom: 4px;
  border-bottom: 2px solid var(--main);
}

.ingredients {
  padding: 0;
  list-style: none;
}

.ingredients li {
  display: flex;
  gap: 16px;
  justify-content: space-between;
  margin: 0;
  padding: 6px 2px;
  border-bottom: 1px dashed var(--line);
}

ol {
  padding-left: 32px;
}

ol li::marker {
  color: var(--main);
  font-size: 20px;
  font-family: var(--title-font);
}
</style>
