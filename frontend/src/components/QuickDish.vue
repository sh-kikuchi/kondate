<script setup lang="ts">
import { CardFlame, ChipText, LoadingLoader, RadioField, TextField } from 'revuekitz'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { ApiError } from '../api/client'
import { DIFFICULTY_NAMES, fetchRecipe, suggestRecipes, type RecipeSummary } from '../api/recipes'
import { quickDish } from '../quickDish'
import AllergyNotice from './AllergyNotice.vue'

const MAX_NAMES = 20
const difficulties = Object.entries(DIFFICULTY_NAMES).map(([value, text]) => ({ text, value }))

const text = ref('')
const error = ref('')
const reasons = ref<string[]>([])
const thinking = ref(false)
const canThink = computed(() => !thinking.value && (quickDish.names.length > 0 || text.value.trim() !== ''))

/** 入力した文字を食材に足す。多すぎるときは、何も足さずに false を返す。 */
function add(): boolean {
  const entered = text.value.split(/[、,，]/).map((name) => name.trim())
  const names = [...new Set([...quickDish.names, ...entered])].filter((name) => name !== '')
  error.value = names.length > MAX_NAMES ? `食材は${MAX_NAMES}個までです。減らしてから足してください。` : ''
  reasons.value = []
  if (error.value) {
    return false
  }
  quickDish.names = names
  text.value = ''
  return true
}

function remove(name: string) {
  quickDish.names = quickDish.names.filter((other) => other !== name)
}

async function think() {
  // 「追加」を押し忘れた文字も使う
  if (thinking.value || !add()) {
    return
  }
  thinking.value = true
  quickDish.recipes = []
  try {
    quickDish.recipes = await suggestRecipes(quickDish.names, quickDish.difficulty)
  } catch (e) {
    error.value = (e as Error).message
    reasons.value = e instanceof ApiError ? e.reasons : []
  } finally {
    thinking.value = false
  }
}

function note(recipe: RecipeSummary): string {
  switch (recipe.status) {
    case 'ok':
      return `${recipe.minutes}分`
    case 'needs_check':
      return '確認が必要'
    case 'ng':
      return '避けたい食材に当たります'
  }
}

// 詳細の画面で質問に答えると、ほかの案の結果も変わる。調べ直せなかった案は、前のまま残す
onMounted(async () => {
  const shown = quickDish.recipes
  const latest = await Promise.all(shown.map((recipe) => fetchRecipe(recipe.id).catch(() => recipe)))
  if (quickDish.recipes === shown) {
    quickDish.recipes = latest
  }
})
</script>

<template>
  <section>
    <h2>とっさの一品</h2>
    <form @submit.prevent="add">
      <label for="ingredient">手元の食材</label>
      <div class="entry">
        <TextField id="ingredient" v-model="text" name="ingredient" class="field" autocomplete="off" />
        <button type="submit">追加</button>
      </div>
    </form>
    <ul v-if="quickDish.names.length" class="names">
      <li v-for="name in quickDish.names" :key="name">
        <ChipText class="chip">
          {{ name }}
          <button type="button" class="remove" :aria-label="`${name}を消す`" @click="remove(name)">×</button>
        </ChipText>
      </li>
    </ul>

    <fieldset>
      <legend>難易度</legend>
      <RadioField v-model="quickDish.difficulty" name="difficulty" class="difficulty" style-reset :items="difficulties" />
    </fieldset>

    <button type="button" class="think" :disabled="!canThink" @click="think">料理を考えてもらう</button>
    <LoadingLoader :show="thinking">料理を考えています</LoadingLoader>

    <div v-if="error" class="error" role="alert">
      <p>{{ error }}</p>
      <ul v-if="reasons.length">
        <li v-for="reason in reasons" :key="reason">{{ reason }}</li>
      </ul>
    </div>

    <template v-if="quickDish.recipes.length">
      <AllergyNotice v-if="quickDish.recipes.some((recipe) => recipe.has_allergy)" />
      <RouterLink v-for="recipe in quickDish.recipes" :key="recipe.id" :to="`/recipes/${recipe.id}`" class="recipe">
        <CardFlame class="card" :title="recipe.title" :subtitle="note(recipe)" />
      </RouterLink>
    </template>
  </section>
</template>

<style scoped>
button {
  min-height: 44px;
  font-size: 16px;
}

.entry {
  display: flex;
  gap: 8px;
}

/* 16pxより小さいと、iPhoneで入力するときに画面が拡大される */
.field {
  flex: 1;
  min-width: 0;
  min-height: 44px;
  box-sizing: border-box;
  font-size: 16px;
}

.entry button {
  flex-shrink: 0;
}

.names {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 8px 0 0;
  padding: 0;
  list-style: none;
}

/* 食材名は100文字まであるので、長いときは折り返す */
.names .chip {
  cursor: default;
  white-space: normal;
  overflow-wrap: anywhere;
}

.remove {
  min-width: 44px;
  border: 0;
  background: none;
}

fieldset {
  margin: 16px 0;
  padding: 0;
  border: 0;
}

.difficulty {
  display: flex;
  gap: 24px;
}

.difficulty :deep(label) {
  display: inline-block;
  padding: 12px 8px;
}

.think {
  width: 100%;
}

.error {
  color: #b00020;
}

.recipe {
  display: block;
  margin-top: 12px;
  color: inherit;
  text-decoration: none;
}

.recipe .card {
  border: 1px solid #ccc;
  overflow-wrap: anywhere;
}
</style>
