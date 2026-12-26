<script setup lang="ts">
import { RadioField } from 'revuekitz'
import { computed, ref } from 'vue'
import { saveAnswers, type Question, type Verdict } from '../api/recipes'
import { useTask } from '../task'

const props = defineProps<{
  questions: Question[]
  /** 全部に答えるまで保存させないか。 */
  requireAll?: boolean
}>()
/** 保存できたので、質問を読み直してほしい。 */
const emit = defineEmits<{ saved: [] }>()

const verdicts = [
  { text: '使える', value: 'ok' },
  { text: '避ける', value: 'ng' },
]

const answers = ref<Record<string, Verdict>>({})
const { busy, error, run } = useTask()

const keyOf = (question: Question) => `${question.avoided_ingredient_id}:${question.ingredient}`

/** 同じ食材が2回出てきても、1回だけ聞く。 */
const uniqueQuestions = computed(() => [
  ...new Map(props.questions.map((question) => [keyOf(question), question])).values(),
])
const answered = computed(() =>
  uniqueQuestions.value.flatMap((question) => {
    const verdict = answers.value[keyOf(question)]
    return verdict ? [{ ...question, verdict }] : []
  }),
)
const canSave = computed(
  () =>
    !busy.value &&
    answered.value.length > 0 &&
    (!props.requireAll || answered.value.length === uniqueQuestions.value.length),
)

async function save() {
  if (canSave.value && (await run(() => saveAnswers(answered.value)))) {
    emit('saved')
  }
}
</script>

<template>
  <form class="questions" @submit.prevent="save">
    <fieldset v-for="question in uniqueQuestions" :key="keyOf(question)">
      <legend>{{ question.message }}</legend>
      <RadioField
        v-model="answers[keyOf(question)]"
        :name="keyOf(question)"
        class="verdicts"
        style-reset
        :items="verdicts"
      />
    </fieldset>
    <button type="submit" :disabled="!canSave">答えを保存する</button>
    <p v-if="error" class="error" role="alert">{{ error }}</p>
  </form>
</template>

<style scoped>
fieldset {
  min-width: 0;
  margin: 0 0 12px;
  padding: 12px;
  border: 1px solid #ccc;
  overflow-wrap: anywhere;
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
