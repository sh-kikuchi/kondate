<script setup lang="ts">
import { ModalDialog, TextField } from 'revuekitz'
import { computed, ref } from 'vue'
import {
  addNgWords,
  KIND_NAMES,
  removeAvoidedIngredient,
  removeWord,
  type AvoidedIngredient,
  type AvoidedWord,
} from '../api/avoided'
import type { Question } from '../api/recipes'
import { splitNames } from '../names'
import { useTask } from '../task'
import NameChips from './NameChips.vue'
import QuestionForm from './QuestionForm.vue'
import WordSuggestion from './WordSuggestion.vue'

const props = defineProps<{
  item: AvoidedIngredient
  /** 使えるか、まだ答えていない常備品の質問。 */
  questions: Question[]
}>()
/** 保存できたので、一覧を読み直してほしい。 */
const emit = defineEmits<{ changed: [] }>()

const text = ref('')
const confirming = ref(false)
const answering = ref(false)
const { busy, error, run } = useTask()

const ngWords = computed(() => props.item.words.filter((word) => word.verdict === 'ng'))
const okWords = computed(() => props.item.words.filter((word) => word.verdict === 'ok'))
const namesOf = (words: AvoidedWord[]) => words.map((word) => word.word)

async function change(work: () => Promise<unknown>) {
  const succeeded = await run(work)
  if (succeeded) {
    emit('changed')
  }
  return succeeded
}

async function addWords() {
  const words = splitNames(text.value)
  if (words.length && (await change(() => addNgWords(props.item.id, words)))) {
    text.value = ''
  }
}

function remove(name: string) {
  const word = props.item.words.find((other) => other.word === name)
  return word && change(() => removeWord(word.id))
}

function removeItem() {
  confirming.value = false
  return change(() => removeAvoidedIngredient(props.item.id))
}
</script>

<template>
  <article class="sheet">
    <header>
      <h3>{{ item.name }}（{{ KIND_NAMES[item.kind] }}）</h3>
      <button type="button" class="delete" :disabled="busy" @click="confirming = true">削除</button>
    </header>

    <div class="ng">
      避ける言葉
      <NameChips v-if="ngWords.length" :names="namesOf(ngWords)" :disabled="busy" @remove="remove" />
      <p v-else-if="item.kind === 'dislike'">避ける言葉がないので、この食材は避けられません。言葉を足してください。</p>
      <p v-else>なし（どの食材も、使えるかを確認します）</p>
    </div>
    <form class="word" @submit.prevent="addWords">
      <TextField
        v-model="text"
        name="word"
        class="field"
        autocomplete="off"
        :aria-label="`${item.name}の避ける言葉`"
      />
      <button type="submit" :disabled="busy">追加</button>
    </form>
    <WordSuggestion :id="item.id" :name="item.name" @saved="emit('changed')" />
    <div v-if="okWords.length" class="ok">
      使える言葉
      <NameChips :names="namesOf(okWords)" :disabled="busy" @remove="remove" />
    </div>
    <template v-if="questions.length">
      <p>常備品のうち{{ questions.length }}つが、使えるか未回答です。</p>
      <button v-if="!answering" type="button" class="answer" @click="answering = true">まとめて答える</button>
      <QuestionForm v-else :questions="questions" @saved="emit('changed')" />
    </template>
    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <div v-if="confirming" class="confirm">
      <ModalDialog is-visible @close="confirming = false">
        <p>「{{ item.name }}」を削除しますか？</p>
        <p>避ける言葉と使える言葉も消え、「{{ item.name }}」を使う料理も出るようになります。</p>
        <button type="button" class="cancel" @click="confirming = false">やめる</button>
        <button type="button" class="yes" @click="removeItem">削除する</button>
      </ModalDialog>
    </div>
  </article>
</template>

<style scoped>
article {
  margin-top: 16px;
  padding: 12px;
}

header,
.word {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: space-between;
}

h3 {
  min-width: 0;
  margin: 0;
  overflow-wrap: anywhere;
}

button {
  flex-shrink: 0;
  min-height: 44px;
  padding: 0 12px;
  font-size: 16px;
}

/* 16pxより小さいと、iPhoneで入力するときに画面が拡大される */
.field {
  flex: 1;
  min-width: 0;
  min-height: 44px;
  box-sizing: border-box;
  font-size: 16px;
}

.ok {
  margin-top: 12px;
}

.confirm {
  overflow-wrap: anywhere;
}

/* 部品の「Close」は英語なので隠し、「やめる」を使う */
.confirm :deep(.revuekitz-modal-dialog-close-btn) {
  display: none;
}

.confirm button {
  margin: 0 8px;
}
</style>
