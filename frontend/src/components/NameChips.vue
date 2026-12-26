<script setup lang="ts">
import { ChipText } from 'revuekitz'

/** 消すボタンが付いた、名前の一覧。 */
defineProps<{ names: string[]; disabled?: boolean }>()
const emit = defineEmits<{ remove: [name: string] }>()
</script>

<template>
  <ul>
    <li v-for="name in names" :key="name">
      <ChipText class="chip">
        {{ name }}
        <button type="button" :aria-label="`${name}を消す`" :disabled="disabled" @click="emit('remove', name)">×</button>
      </ChipText>
    </li>
  </ul>
</template>

<style scoped>
ul {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin: 8px 0;
  padding: 0;
  list-style: none;
}

/* 名前は100文字まであるので、長いときは折り返す */
.chip {
  cursor: default;
  white-space: normal;
  overflow-wrap: anywhere;
}

button {
  min-width: 44px;
  min-height: 44px;
  border: 0;
  background: none;
  font-size: 16px;
}
</style>
